<?php
header('Content-Type: application/json');
include_once('../includes/db_config.php');

// --- Helper functions ---
function detectLanguage($text) { return preg_match('/[\x{0980}-\x{09FF}]/u', $text) ? 'bn' : 'en'; }
function toBengaliNumerals($number) { return str_replace(range(0, 9), ['০','১','২','৩','৪','৫','৬','৭','৮','৯'], $number); }

$userInput = isset($_POST['message']) ? trim($_POST['message']) : '';
$lang = detectLanguage($userInput);

$default_responses = ['en' => "Sorry, I couldn't understand. Try asking about doctors, hospitals, medicines, blood bank, lab tests, or ambulance services.", 'bn' => "দুঃখিত, আমি বুঝতে পারিনি। ডাক্তার, হাসপাতাল, ঔষধ, রক্ত, ল্যাব টেস্ট বা অ্যাম্বুলেন্স সম্পর্কে জিজ্ঞাসা করুন।"];
$response = ['reply' => $default_responses[$lang]];

if (empty($userInput)) { echo json_encode($response); exit(); }

// --- Keyword & Intent Detection (Extended) ---
$keywords = [
    'doctor'    => ['doctor', 'dr.', 'dr', 'ডাঃ', 'ডা.', 'ডাক্তার', 'specialist', 'বিশেষজ্ঞ'],
    'hospital'  => ['hospital', 'medical', 'clinic', 'হাসপাতাল', 'মেডিকেল', 'ক্লিনিক'],
    'symptom'   => ['symptom', 'feel', 'have', 'pain', 'headache', 'fever', 'cough', 'problem', 'সমস্যা', 'মনে হচ্ছে', 'জ্বর', 'ব্যথা', 'মাথাব্যথা', 'sick', 'ill', 'অসুস্থ'],
    'medicine'  => ['medicine', 'drug', 'tablet', 'capsule', 'syrup', 'ঔষধ', 'ওষুধ', 'ট্যাবলেট', 'ক্যাপসুল', 'সিরাপ', 'paracetamol', 'napa', 'antibiotic'],
    'blood'     => ['blood', 'donor', 'রক্ত', 'ব্লাড', 'দাতা', 'blood bank', 'রক্তদান', 'A+', 'B+', 'O+', 'AB+', 'A-', 'B-', 'O-', 'AB-'],
    'ambulance' => ['ambulance', 'emergency', 'অ্যাম্বুলেন্স', 'এম্বুলেন্স', 'জরুরি', 'ইমার্জেন্সি'],
    'lab_test'  => ['test', 'lab', 'blood test', 'x-ray', 'xray', 'mri', 'ct scan', 'urine test', 'টেস্ট', 'ল্যাব', 'পরীক্ষা', 'এক্সরে'],
    'ignore'    => ['about', 'info', 'details', 'tell me', 'সম্পর্কে', 'তথ্য', 'দিন', 'জানতে', 'চাই', 'কোথায়', 'where', 'find', 'খুঁজুন', 'দরকার', 'need']
];

// Determine intent with priority
$intent = 'unknown';
$matchKeyword = function($category) use ($keywords, $userInput) {
    return count(array_filter($keywords[$category], fn($k) => stripos($userInput, $k) !== false)) > 0;
};

if ($matchKeyword('blood')) {
    $intent = 'blood';
} elseif ($matchKeyword('ambulance')) {
    $intent = 'ambulance';
} elseif ($matchKeyword('lab_test')) {
    $intent = 'lab_test';
} elseif ($matchKeyword('medicine')) {
    $intent = 'medicine';
} elseif ($matchKeyword('symptom')) {
    $intent = 'symptom';
} elseif ($matchKeyword('hospital')) {
    $intent = 'hospital';
} elseif ($matchKeyword('doctor')) {
    $intent = 'doctor';
}

// Fallback: If intent is unknown, check if the userInput matches any doctor or hospital name directly
if ($intent === 'unknown' && strlen($userInput) > 2) {
    $search_param = "%$userInput%";
    
    // Check for doctor names (searching in users table linked to verified doctors)
    $check_doc = $conn->prepare("SELECT d.id FROM doctors d JOIN users u ON d.user_id = u.id WHERE u.full_name LIKE ? AND d.is_verified = 'Verified' LIMIT 1");
    $check_doc->bind_param("s", $search_param);
    $check_doc->execute();
    if ($check_doc->get_result()->num_rows > 0) {
        $intent = 'doctor';
    } else {
        // Check for hospital names
        $check_hosp = $conn->prepare("SELECT id FROM hospitals WHERE name LIKE ? LIMIT 1");
        $check_hosp->bind_param("s", $search_param);
        $check_hosp->execute();
        if ($check_hosp->get_result()->num_rows > 0) {
            $intent = 'hospital';
        }
    }
}

// =====================================================================
// --- Process Request Based on Intent ---
// =====================================================================

$entity_name = trim(str_ireplace(array_merge($keywords['doctor'], $keywords['hospital'], $keywords['ignore']), '', $userInput));

switch ($intent) {
    // -------------------------------------------------------------
    // CASE: HOSPITAL SEARCH (UPDATED: SHOW ALL BRANCHES)
    // -------------------------------------------------------------
    case 'hospital':
        $all_hospitals_stmt = $conn->prepare("SELECT id, name FROM hospitals");
        $all_hospitals_stmt->execute();
        $all_hospitals_q = $all_hospitals_stmt->get_result();
        $all_hospitals = $all_hospitals_q->fetch_all(MYSQLI_ASSOC);
        
        $matched_hospital_id = null;
        $max_match_length = 0;
        
        foreach ($all_hospitals as $hospital) {
            if (stripos($userInput, $hospital['name']) !== false) {
                if (strlen($hospital['name']) > $max_match_length) {
                    $max_match_length = strlen($hospital['name']);
                    $matched_hospital_id = $hospital['id'];
                }
            }
        }
        
        if ($matched_hospital_id !== null) {
            // Fetch all branches for this hospital
            $stmt = $conn->prepare("
                SELECT h.name as hospital_name, hb.branch_name, hb.address, hb.hotline, AVG(r.rating) as avg_rating
                FROM hospital_branches hb
                JOIN hospitals h ON hb.hospital_id = h.id
                LEFT JOIN ratings r ON h.id = r.rateable_id AND r.rateable_type = 'Hospital'
                WHERE h.id = ? AND hb.status = 'Active'
                GROUP BY hb.id
            ");
            $stmt->bind_param("i", $matched_hospital_id);
            $stmt->execute();
            $branches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            if (!empty($branches)) {
                $h_name = $branches[0]['hospital_name'];
                if ($lang === 'bn') {
                    $reply = "🏥 **{$h_name}-এর শাখাসমূহ:**\n\n";
                    foreach ($branches as $b) {
                        $rating = $b['avg_rating'] ? toBengaliNumerals(round($b['avg_rating'], 1)) . '/৫' : 'নেই';
                        $reply .= "📍 **" . htmlspecialchars($b['branch_name']) . "**\n";
                        $reply .= "   ঠিকানা: " . htmlspecialchars($b['address']) . "\n";
                        $reply .= "   📞 হটলান: " . htmlspecialchars($b['hotline']) . "\n";
                        $reply .= "   ⭐ রেটিং: " . $rating . "\n\n";
                    }
                } else {
                    $reply = "🏥 **Branches of {$h_name}:**\n\n";
                    foreach ($branches as $b) {
                        $rating = $b['avg_rating'] ? round($b['avg_rating'], 1) . '/5' : 'N/A';
                        $reply .= "📍 **" . htmlspecialchars($b['branch_name']) . "**\n";
                        $reply .= "   Address: " . htmlspecialchars($b['address']) . "\n";
                        $reply .= "   Hotline: " . htmlspecialchars($b['hotline']) . "\n";
                        $reply .= "   ⭐ Rating: " . $rating . "\n\n";
                    }
                }
                $response['reply'] = $reply;
            } else {
                $response['reply'] = ($lang === 'bn') ? 'এই হাসপাতালের কোনো চালু শাখা খুঁজে পাওয়া যায়নি।' : 'No active branches found for this hospital.';
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? 'আপনার প্রশ্নে কোনো হাসপাতালের নাম খুঁজে পাওয়া যায়নি।' : 'No hospital name found in your query.';
        }
        break;

    // -------------------------------------------------------------
    // CASE: DOCTOR SEARCH (UPDATED: SHOW ALL MATCHES)
    // -------------------------------------------------------------
    case 'doctor':
        // Search by name directly in query
        // Clean name but also try a search with the raw name if no results
        $cleaned_name = trim(str_ireplace(array_merge($keywords['doctor'], $keywords['ignore']), '', $userInput));
        $search_paths = array_unique([$cleaned_name, $userInput]); // Try both cleaned and raw
        
        $doctors = [];
        foreach ($search_paths as $path) {
            if (strlen($path) < 3) continue;
            $search_param = "%$path%";
            $stmt = $conn->prepare("
                SELECT u.full_name, s.name_bn as specialization_bn, s.name_en as specialization_en, 
                       h.name as hospital_name, hb.branch_name, AVG(r.rating) as avg_rating
                FROM doctors d 
                JOIN users u ON d.user_id = u.id 
                LEFT JOIN specializations s ON d.specialization_id = s.id 
                LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id 
                LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id 
                LEFT JOIN hospitals h ON hb.hospital_id = h.id 
                LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor' 
                WHERE (u.full_name LIKE ? OR u.phone LIKE ?) AND d.is_verified = 'Verified'
                GROUP BY d.id
                ORDER BY u.full_name
            ");
            $stmt->bind_param("ss", $search_param, $search_param);
            $stmt->execute();
            $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            if (!empty($results)) {
                $doctors = $results;
                break; // Found matches, no need to try more paths
            }
        }
        
        if (!empty($doctors)) {
                if ($lang === 'bn') {
                    $reply = "🩺 **ডাক্তার খুঁজে পাওয়া গেছে:**\n\n";
                    foreach ($doctors as $d) {
                        $spec = $d['specialization_bn'] ?: $d['specialization_en'];
                        $rating = $d['avg_rating'] ? toBengaliNumerals(round($d['avg_rating'], 1)) . '/৫' : 'নেই';
                        $reply .= "👤 **" . htmlspecialchars($d['full_name']) . "**\n";
                        $reply .= "   বিশেষজ্ঞ: " . htmlspecialchars($spec) . "\n";
                        $reply .= "   🏥 " . htmlspecialchars($d['hospital_name'] ?? 'চেম্বার') . ($d['branch_name'] ? " (" . htmlspecialchars($d['branch_name']) . ")" : "") . "\n";
                        $reply .= "   ⭐ " . $rating . "\n\n";
                    }
                } else {
                    $reply = "🩺 **Doctors Found:**\n\n";
                    foreach ($doctors as $d) {
                        $spec = $d['specialization_en'];
                        $rating = $d['avg_rating'] ? round($d['avg_rating'], 1) . '/5' : 'N/A';
                        $reply .= "👤 **" . htmlspecialchars($d['full_name']) . "**\n";
                        $reply .= "   Specialist: " . htmlspecialchars($spec) . "\n";
                        $reply .= "   🏥 " . htmlspecialchars($d['hospital_name'] ?? 'Chamber') . ($d['branch_name'] ? " (" . htmlspecialchars($d['branch_name']) . ")" : "") . "\n";
                        $reply .= "   ⭐ " . $rating . "\n\n";
                    }
                }
                $response['reply'] = $reply;
            } else {
                $response['reply'] = ($lang === 'bn') ? 'এই নামে কোনো ডাক্তার খুঁজে পাওয়া যায়নি।' : 'No doctor found with this name.';
            }
        break;

    // -------------------------------------------------------------
    // CASE: BLOOD BANK / DONOR SEARCH
    // -------------------------------------------------------------
    case 'blood':
        // Extract blood group from query
        $blood_groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        $found_group = null;
        foreach ($blood_groups as $group) {
            if (stripos($userInput, $group) !== false) {
                $found_group = $group;
                break;
            }
        }
        
        if ($found_group) {
            // Search blood bank stock
            $stmt = $conn->prepare("
                SELECT bbs.units_available, hb.branch_name, h.name as hospital_name, hb.hotline
                FROM blood_bank_stock bbs
                JOIN hospital_branches hb ON bbs.branch_id = hb.id
                JOIN hospitals h ON hb.hospital_id = h.id
                WHERE bbs.blood_group = ? AND bbs.units_available > 0
                ORDER BY bbs.units_available DESC LIMIT 3
            ");
            $stmt->bind_param("s", $found_group);
            $stmt->execute();
            $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            if (!empty($results)) {
                if ($lang === 'bn') {
                    $reply = "🩸 **{$found_group} রক্ত পাওয়া যাচ্ছে:**\n\n";
                    foreach ($results as $r) {
                        $reply .= "🏥 " . htmlspecialchars($r['hospital_name']) . " - " . htmlspecialchars($r['branch_name']) . "\n";
                        $reply .= "   📦 " . toBengaliNumerals($r['units_available']) . " ইউনিট | 📞 " . htmlspecialchars($r['hotline'] ?? 'N/A') . "\n\n";
                    }
                    $reply .= "রক্তের জন্য সরাসরি হাসপাতালে যোগাযোগ করুন।";
                } else {
                    $reply = "🩸 **{$found_group} Blood Available:**\n\n";
                    foreach ($results as $r) {
                        $reply .= "🏥 " . htmlspecialchars($r['hospital_name']) . " - " . htmlspecialchars($r['branch_name']) . "\n";
                        $reply .= "   📦 " . $r['units_available'] . " units | 📞 " . htmlspecialchars($r['hotline'] ?? 'N/A') . "\n\n";
                    }
                    $reply .= "Contact the hospital directly for blood requirements.";
                }
                $response['reply'] = $reply;
            } else {
                // Search donors
                $stmt = $conn->prepare("
                    SELECT full_name, phone, upazila_id 
                    FROM users 
                    WHERE blood_group = ? AND is_donor = 1 AND donor_availability = 'Available' AND is_active = 1
                    LIMIT 3
                ");
                $stmt->bind_param("s", $found_group);
                $stmt->execute();
                $donors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                
                if (!empty($donors)) {
                    if ($lang === 'bn') {
                        $reply = "🩸 **{$found_group} রক্তদাতা পাওয়া গেছে:**\n\n";
                        foreach ($donors as $d) {
                            $reply .= "👤 " . htmlspecialchars($d['full_name']) . "\n   📞 " . htmlspecialchars($d['phone']) . "\n\n";
                        }
                    } else {
                        $reply = "🩸 **{$found_group} Donors Available:**\n\n";
                        foreach ($donors as $d) {
                            $reply .= "👤 " . htmlspecialchars($d['full_name']) . "\n   📞 " . htmlspecialchars($d['phone']) . "\n\n";
                        }
                    }
                    $response['reply'] = $reply;
                } else {
                    $response['reply'] = ($lang === 'bn') ? "দুঃখিত, {$found_group} রক্ত বা রক্তদাতা এই মুহূর্তে পাওয়া যাচ্ছে না।" : "Sorry, {$found_group} blood or donors are not available at this moment.";
                }
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? "কোন রক্তের গ্রুপ উল্লেখ করুন। যেমন: A+, B-, O+ ইত্যাদি।" : "Please specify a blood group. Example: A+, B-, O+, etc.";
        }
        break;

    // -------------------------------------------------------------
    // CASE: AMBULANCE SERVICE
    // -------------------------------------------------------------
    case 'ambulance':
        // Get ambulance pricing info
        $pricing = $conn->query("SELECT ambulance_type, base_fare, per_km_rate FROM ambulance_pricing WHERE is_active = 1 ORDER BY base_fare")->fetch_all(MYSQLI_ASSOC);
        
        if ($lang === 'bn') {
            $reply = "🚑 **জরুরি অ্যাম্বুলেন্স সেবা**\n\n";
            $reply .= "আমাদের ২৪/৭ অ্যাম্বুলেন্স সেবা পাওয়া যায়।\n\n";
            $reply .= "**ভাড়ার হার:**\n";
            foreach ($pricing as $p) {
                $reply .= "• " . $p['ambulance_type'] . ": ৳" . toBengaliNumerals($p['base_fare']) . " + ৳" . toBengaliNumerals($p['per_km_rate']) . "/কিমি\n";
            }
            $reply .= "\n🔗 অ্যাম্বুলেন্স বুক করতে **book_ambulance_v2.php** পেজে যান।";
            $reply .= "\n\n📞 জরুরি হেল্পলাইন: 999";
        } else {
            $reply = "🚑 **Emergency Ambulance Service**\n\n";
            $reply .= "24/7 ambulance service is available.\n\n";
            $reply .= "**Fare Rates:**\n";
            foreach ($pricing as $p) {
                $reply .= "• " . $p['ambulance_type'] . ": ৳" . $p['base_fare'] . " + ৳" . $p['per_km_rate'] . "/km\n";
            }
            $reply .= "\n🔗 Visit **book_ambulance_v2.php** to book an ambulance.";
            $reply .= "\n\n📞 Emergency Helpline: 999";
        }
        $response['reply'] = $reply;
        break;

    // -------------------------------------------------------------
    // CASE: LAB TEST SEARCH
    // -------------------------------------------------------------
    case 'lab_test':
        // Try to find test name in input
        $test_search = trim(str_ireplace(array_merge($keywords['lab_test'], $keywords['ignore']), '', $userInput));
        
        if (strlen($test_search) > 2) {
            $search_param = "%$test_search%";
            $stmt = $conn->prepare("
                SELECT lt.test_name as name, lt.price, ltc.category_name as category, h.name as hospital_name
                FROM lab_tests lt
                LEFT JOIN lab_test_categories ltc ON lt.category_id = ltc.id
                LEFT JOIN hospital_branches hb ON lt.branch_id = hb.id
                LEFT JOIN hospitals h ON hb.hospital_id = h.id
                WHERE lt.test_name LIKE ? OR lt.description LIKE ?
                ORDER BY lt.price ASC
                LIMIT 5
            ");
            $stmt->bind_param("ss", $search_param, $search_param);
            $stmt->execute();
            $tests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            if (!empty($tests)) {
                if ($lang === 'bn') {
                    $reply = "🔬 **ল্যাব টেস্ট খুঁজে পাওয়া গেছে:**\n\n";
                    foreach ($tests as $t) {
                        $reply .= "• **" . htmlspecialchars($t['name']) . "**\n";
                        $reply .= "   💰 ৳" . toBengaliNumerals($t['price']) . " | 🏥 " . htmlspecialchars($t['hospital_name'] ?? 'N/A') . "\n\n";
                    }
                    $reply .= "টেস্ট বুক করতে **lab_tests.php** পেজে যান।";
                } else {
                    $reply = "🔬 **Lab Tests Found:**\n\n";
                    foreach ($tests as $t) {
                        $reply .= "• **" . htmlspecialchars($t['name']) . "**\n";
                        $reply .= "   💰 ৳" . $t['price'] . " | 🏥 " . htmlspecialchars($t['hospital_name'] ?? 'N/A') . "\n\n";
                    }
                    $reply .= "Visit **lab_tests.php** to book a test.";
                }
                $response['reply'] = $reply;
            } else {
                $response['reply'] = ($lang === 'bn') ? "দুঃখিত, এই নামে কোন ল্যাব টেস্ট পাওয়া যায়নি।" : "Sorry, no lab test found with that name.";
            }
        } else {
            // Show popular tests
            // Efficient random selection: Get all IDs first, pick random ones, then fetch details
            $all_ids = $conn->query("SELECT id FROM lab_tests WHERE deleted_at IS NULL")->fetch_all(MYSQLI_ASSOC);
            $popular = [];
            if (!empty($all_ids)) {
                $random_keys = array_rand($all_ids, min(5, count($all_ids)));
                if (!is_array($random_keys)) $random_keys = [$random_keys];
                
                $ids_to_fetch = [];
                foreach ($random_keys as $key) {
                    $ids_to_fetch[] = $all_ids[$key]['id'];
                }
                
                if (!empty($ids_to_fetch)) {
                    $ids_str = implode(',', $ids_to_fetch);
                    $popular = $conn->query("SELECT test_name as name, price FROM lab_tests WHERE id IN ($ids_str)")->fetch_all(MYSQLI_ASSOC);
                }
            }
            if ($lang === 'bn') {
                $reply = "🔬 **জনপ্রিয় ল্যাব টেস্ট:**\n\n";
                foreach ($popular as $t) {
                    $reply .= "• " . htmlspecialchars($t['name']) . " - ৳" . toBengaliNumerals($t['price']) . "\n";
                }
                $reply .= "\nকোন নির্দিষ্ট টেস্টের জন্য জিজ্ঞাসা করুন।";
            } else {
                $reply = "🔬 **Popular Lab Tests:**\n\n";
                foreach ($popular as $t) {
                    $reply .= "• " . htmlspecialchars($t['name']) . " - ৳" . $t['price'] . "\n";
                }
                $reply .= "\nAsk for a specific test to get more details.";
            }
            $response['reply'] = $reply;
        }
        break;

    // -------------------------------------------------------------
    // CASE: MEDICINE SEARCH
    // -------------------------------------------------------------
    case 'medicine':
        $med_search = trim(str_ireplace(array_merge($keywords['medicine'], $keywords['ignore']), '', $userInput));
        
        if (strlen($med_search) > 2) {
            $search_param = "%$med_search%";
            $stmt = $conn->prepare("
                SELECT medicine_name, generic_name, manufacturer, dosage_form
                FROM medicines
                WHERE medicine_name LIKE ? OR generic_name LIKE ?
                LIMIT 5
            ");
            $stmt->bind_param("ss", $search_param, $search_param);
            $stmt->execute();
            $meds = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            
            if (!empty($meds)) {
                if ($lang === 'bn') {
                    $reply = "💊 **ঔষধ খুঁজে পাওয়া গেছে:**\n\n";
                    foreach ($meds as $m) {
                        $reply .= "• **" . htmlspecialchars($m['medicine_name']) . "**\n";
                        $reply .= "   জেনেরিক: " . htmlspecialchars($m['generic_name'] ?? 'N/A') . "\n";
                        $reply .= "   প্রস্তুতকারক: " . htmlspecialchars($m['manufacturer'] ?? 'N/A') . "\n\n";
                    }
                    $reply .= "⚠️ ঔষধ সেবনের আগে অবশ্যই ডাক্তারের পরামর্শ নিন।";
                } else {
                    $reply = "💊 **Medicines Found:**\n\n";
                    foreach ($meds as $m) {
                        $reply .= "• **" . htmlspecialchars($m['medicine_name']) . "**\n";
                        $reply .= "   Generic: " . htmlspecialchars($m['generic_name'] ?? 'N/A') . "\n";
                        $reply .= "   Manufacturer: " . htmlspecialchars($m['manufacturer'] ?? 'N/A') . "\n\n";
                    }
                    $reply .= "⚠️ Always consult a doctor before taking any medicine.";
                }
                $response['reply'] = $reply;
            } else {
                $response['reply'] = ($lang === 'bn') ? "দুঃখিত, এই নামে কোন ঔষধ পাওয়া যায়নি।" : "Sorry, no medicine found with that name.";
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? "কোন নির্দিষ্ট ঔষধের নাম লিখুন। যেমন: Napa, Paracetamol ইত্যাদি।" : "Please specify a medicine name. Example: Napa, Paracetamol, etc.";
        }
        break;

    // -------------------------------------------------------------
    // CASE: USER IS DESCRIBING SYMPTOMS (UPDATED: DISTRICT-WISE SUGGESTIONS)
    // -------------------------------------------------------------
    case 'symptom':
        // Step 1: Find all symptoms mentioned in the user's input
        $found_symptoms_en = [];
        $symptoms_stmt = $conn->prepare("SELECT symptom_name_en, symptom_name_bn FROM symptoms");
        $symptoms_stmt->execute();
        $symptoms_result = $symptoms_stmt->get_result();
        while ($row = $symptoms_result->fetch_assoc()) {
            if (stripos($userInput, $row['symptom_name_en']) !== false || (!empty($row['symptom_name_bn']) && stripos($userInput, $row['symptom_name_bn']) !== false)) {
                $found_symptoms_en[] = $row['symptom_name_en'];
            }
        }
        $found_symptoms_en = array_unique($found_symptoms_en);

        // Step 2: If any symptoms were found, find the best doctor PER DISTRICT
        if (!empty($found_symptoms_en)) {
            $placeholders = str_repeat('?,', count($found_symptoms_en) - 1) . '?';
            $types = str_repeat('s', count($found_symptoms_en));

            // Query to get doctors relevant to symptoms, including district info
            // Joining properly to get district from Hospital Branch OR User Address (fallback)
            $query = "
                SELECT
                    u.full_name,
                    s.name_bn as specialization_bn,
                    s.name_en as specialization_en,
                    h.name as hospital_name,
                    hb.branch_name,
                    dist.name as district_name,
                    AVG(r.rating) as avg_rating
                FROM doctors d
                JOIN users u ON d.user_id = u.id
                JOIN specializations s ON d.specialization_id = s.id
                JOIN symptom_specialization_mapping ssm ON s.id = ssm.specialization_id
                JOIN symptoms sym ON ssm.symptom_id = sym.id
                LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id
                LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id
                LEFT JOIN hospitals h ON hb.hospital_id = h.id
                LEFT JOIN upazilas up ON hb.upazila_id = up.id
                LEFT JOIN districts dist ON up.district_id = dist.id
                LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
                WHERE sym.symptom_name_en IN ($placeholders) AND d.is_verified = 'Verified' AND dist.name IS NOT NULL
                GROUP BY d.id
                ORDER BY dist.name, avg_rating DESC
            ";

            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$found_symptoms_en);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $districts_covered = [];
            $output_doctors = [];
            
            // Pick the top doctor per district
            while ($row = $result->fetch_assoc()) {
                $dist = $row['district_name'];
                if (!in_array($dist, $districts_covered)) {
                    $districts_covered[] = $dist;
                    $output_doctors[] = $row;
                }
            }

            if (!empty($output_doctors)) {
                if ($lang === 'bn') {
                    $reply = "আপনার লক্ষণ অনুযায়ী, জেলাভিত্তিক সেরা ডাক্তারদের তালিকা:\n\n";
                    foreach ($output_doctors as $doc) {
                        $spec = $doc['specialization_bn'] ?: $doc['specialization_en'];
                        $rating = $doc['avg_rating'] ? toBengaliNumerals(round($doc['avg_rating'], 1)) . '⭐' : '';
                        $reply .= "📍 **" . htmlspecialchars($doc['district_name']) . "**\n";
                        $reply .= "   👨‍⚕️ " . htmlspecialchars($doc['full_name']) . " ($spec)\n";
                        $reply .= "   🏥 " . htmlspecialchars($doc['hospital_name']) . " " . $rating . "\n\n";
                    }
                    $reply .= "বিস্তারিত দেখতে ডাক্তারদের প্রোফাইল ভিসিট করুন।";
                } else {
                    $reply = "Based on your symptoms, here are the best doctors by district:\n\n";
                    foreach ($output_doctors as $doc) {
                        $spec = $doc['specialization_en'];
                        $rating = $doc['avg_rating'] ? round($doc['avg_rating'], 1) . '⭐' : '';
                        $reply .= "📍 **" . htmlspecialchars($doc['district_name']) . "**\n";
                        $reply .= "   👨‍⚕️ " . htmlspecialchars($doc['full_name']) . " ($spec)\n";
                        $reply .= "   🏥 " . htmlspecialchars($doc['hospital_name']) . " " . $rating . "\n\n";
                    }
                    $reply .= "Visit doctor profiles for more details.";
                }
                $response['reply'] = $reply;
            } else {
                  $response['reply'] = ($lang === 'bn') ? 'আপনার লক্ষণের জন্য এই মুহূর্তে কোনো বিশেষজ্ঞ ডাক্তারের তথ্য আমাদের ডাটাবেসে নেই।' : 'No specialist suggestions found in our database for your symptoms at this time.';
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? 'আপনার বর্ণিত লক্ষণগুলো চিনতে পারিনি। অনুগ্রহ করে আরও বিস্তারিত বলুন।' : 'I could not recognize the symptoms you described. Please provide more details.';
        }
        break;
}
echo json_encode($response);
$conn->close();
?>
