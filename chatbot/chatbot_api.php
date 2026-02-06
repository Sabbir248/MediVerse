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

// =====================================================================
// --- Process Request Based on Intent ---
// =====================================================================

$entity_name = trim(str_ireplace(array_merge($keywords['doctor'], $keywords['hospital'], $keywords['ignore']), '', $userInput));

switch ($intent) {
    case 'hospital':
        $all_hospitals_stmt = $conn->prepare("SELECT id, name FROM hospitals");
        $all_hospitals_stmt->execute();
        $all_hospitals_q = $all_hospitals_stmt->get_result();
        $all_hospitals = $all_hospitals_q->fetch_all(MYSQLI_ASSOC);
        $best_match_id = null; $max_match_length = 0;
        foreach ($all_hospitals as $hospital) {
            if (stripos($userInput, $hospital['name']) !== false) {
                if (strlen($hospital['name']) > $max_match_length) {
                    $max_match_length = strlen($hospital['name']);
                    $best_match_id = $hospital['id'];
                }
            }
        }
        if ($best_match_id !== null) {
            $stmt = $conn->prepare("SELECT h.name, hb.address, hb.hotline, AVG(r.rating) as avg_rating FROM hospitals h LEFT JOIN hospital_branches hb ON h.id = hb.hospital_id AND hb.is_main_branch = 1 LEFT JOIN ratings r ON h.id = r.rateable_id AND r.rateable_type = 'Hospital' WHERE h.id = ? GROUP BY h.id");
            $stmt->bind_param("i", $best_match_id); $stmt->execute();
            if ($hospital_details = $stmt->get_result()->fetch_assoc()) {
                $rating = $hospital_details['avg_rating'] ? round($hospital_details['avg_rating'], 1) : null;
                $response['reply'] = "🏥 **" . htmlspecialchars($hospital_details['name']) . "**\n\n" . "📍 ঠিকানা: " . htmlspecialchars($hospital_details['address'] ?? 'N/A') . "\n" . "📞 হটলাইন: " . htmlspecialchars($hospital_details['hotline'] ?? 'N/A') . "\n" . "⭐ গড় রেটিং: " . ($rating ? ($lang === 'bn' ? toBengaliNumerals($rating) . '/৫' : $rating . '/5') : 'নেই');
            } else {
                $response['reply'] = ($lang === 'bn') ? 'এই হাসপাতালের বিস্তারিত তথ্য খুঁজে পাওয়া যায়নি।' : 'Could not find details for this hospital.';
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? 'আপনার প্রশ্নে কোনো হাসপাতালের নাম খুঁজে পাওয়া যায়নি।' : 'No hospital name found in your query.';
        }
        break;

    case 'doctor':
        $all_doctors_stmt = $conn->prepare("SELECT d.id, u.full_name FROM doctors d JOIN users u ON d.user_id = u.id WHERE d.is_verified = 1");
        $all_doctors_stmt->execute();
        $all_doctors_q = $all_doctors_stmt->get_result();
        $all_doctors = $all_doctors_q->fetch_all(MYSQLI_ASSOC);
        $best_match_id = null; $max_match_length = 0;
        foreach ($all_doctors as $doctor) {
            if (stripos($userInput, $doctor['full_name']) !== false) {
                if (strlen($doctor['full_name']) > $max_match_length) {
                    $max_match_length = strlen($doctor['full_name']);
                    $best_match_id = $doctor['id'];
                }
            }
        }
        if ($best_match_id !== null) {
            $stmt = $conn->prepare("SELECT u.full_name, s.name_bn as specialization, h.name as hospital_name, AVG(r.rating) as avg_rating FROM doctors d JOIN users u ON d.user_id = u.id JOIN specializations s ON d.specialization_id = s.id LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id LEFT JOIN hospitals h ON hb.hospital_id = h.id LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor' WHERE d.id = ? GROUP BY d.id");
            $stmt->bind_param("i", $best_match_id); $stmt->execute();
            if ($doctor_details = $stmt->get_result()->fetch_assoc()) {
                $rating = $doctor_details['avg_rating'] ? round($doctor_details['avg_rating'], 1) : null;
                if ($lang === 'bn') {
                    $reply = "🩺 **" . htmlspecialchars($doctor_details['full_name']) . "**\n\n";
                    $reply .= "বিশেষজ্ঞ: " . htmlspecialchars($doctor_details['specialization']) . "\n";
                    $reply .= "🏥 হাসপাতাল: " . htmlspecialchars($doctor_details['hospital_name'] ?? 'Chamber/Online') . "\n";
                    $reply .= "⭐ গড় রেটিং: " . ($rating ? toBengaliNumerals($rating) . '/৫' : 'নেই') . "\n\n";
                    $reply .= "আপনি তার প্রোফাইল দেখে অ্যাপয়েন্টমেন্ট নিতে পারেন।";
                } else {
                    $reply = "🩺 **" . htmlspecialchars($doctor_details['full_name']) . "**\n\n";
                    $reply .= "Specialist: " . htmlspecialchars($doctor_details['specialization']) . "\n";
                    $reply .= "🏥 Hospital: " . htmlspecialchars($doctor_details['hospital_name'] ?? 'Chamber/Online') . "\n";
                    $reply .= "⭐ Average Rating: " . ($rating ? $rating . '/5' : 'N/A') . "\n\n";
                    $reply .= "You can view their profile to book an appointment.";
                }
                $response['reply'] = $reply;
            } else {
                $response['reply'] = ($lang === 'bn') ? 'এই ডাক্তারের বিস্তারিত তথ্য খুঁজে পাওয়া যায়নি।' : 'Could not find details for this doctor.';
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? 'আপনার প্রশ্নে কোনো ডাক্তারের নাম খুঁজে পাওয়া যায়নি।' : 'No doctor name found in your query.';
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
                SELECT lt.name, lt.price, ltc.name as category, h.name as hospital_name
                FROM lab_tests lt
                LEFT JOIN lab_test_categories ltc ON lt.category_id = ltc.id
                LEFT JOIN hospital_branches hb ON lt.branch_id = hb.id
                LEFT JOIN hospitals h ON hb.hospital_id = h.id
                WHERE lt.name LIKE ? OR lt.description LIKE ?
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
            $popular = $conn->query("SELECT name, price FROM lab_tests ORDER BY RAND() LIMIT 5")->fetch_all(MYSQLI_ASSOC);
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
    // CASE: USER IS DESCRIBING SYMPTOMS (FULL AND CORRECTED LOGIC)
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

        // Step 2: If any symptoms were found, find the best doctor
        if (!empty($found_symptoms_en)) {
            $placeholders = str_repeat('?,', count($found_symptoms_en) - 1) . '?';
            $types = str_repeat('s', count($found_symptoms_en));

            $query = "
                SELECT
                    u.full_name,
                    s.name_bn as specialization,
                    h.name as hospital_name,
                    d.id as doctor_id,
                    AVG(r.rating) as avg_rating
                FROM doctors d
                JOIN users u ON d.user_id = u.id
                JOIN specializations s ON d.specialization_id = s.id
                JOIN symptom_specialization_mapping ssm ON s.id = ssm.specialization_id
                JOIN symptoms sym ON ssm.symptom_id = sym.id
                LEFT JOIN doctor_schedules ds ON d.id = ds.doctor_id
                LEFT JOIN hospital_branches hb ON ds.branch_id = hb.id
                LEFT JOIN hospitals h ON hb.hospital_id = h.id
                LEFT JOIN ratings r ON d.id = r.rateable_id AND r.rateable_type = 'Doctor'
                WHERE sym.symptom_name_en IN ($placeholders) AND d.is_verified = 1
                GROUP BY d.id
                ORDER BY avg_rating DESC
                LIMIT 1
            ";

            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$found_symptoms_en);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($doctor = $result->fetch_assoc()) {
                if ($lang === 'bn') {
                    $reply = "আপনার লক্ষণ অনুযায়ী, আপনার জন্য সেরা পরামর্শ হতে পারেন:\n\n";
                    $reply .= "🩺 **" . htmlspecialchars($doctor['full_name']) . "**\n";
                    $reply .= "বিশেষজ্ঞ: " . htmlspecialchars($doctor['specialization']) . "\n";
                    $reply .= "🏥 হাসপাতাল: " . htmlspecialchars($doctor['hospital_name'] ?? 'Chamber/Online') . "\n\n";
                    $reply .= "তিনি একজন উচ্চ-রেটিং সম্পন্ন ডাক্তার। আপনি তার প্রোফাইল দেখে অ্যাপয়েন্টমেন্ট নিতে পারেন।";
                } else {
                    $reply = "Based on your symptoms, the best suggestion could be:\n\n";
                    $reply .= "🩺 **" . htmlspecialchars($doctor['full_name']) . "**\n";
                    $reply .= "Specialist: " . htmlspecialchars($doctor['specialization']) . "\n";
                    $reply .= "🏥 Hospital: " . htmlspecialchars($doctor['hospital_name'] ?? 'Chamber/Online') . "\n\n";
                    $reply .= "This is a highly-rated doctor. You can view their profile to book an appointment.";
                }
                $response['reply'] = $reply;
            } else {
                 $response['reply'] = ($lang === 'bn') ? 'আপনার লক্ষণের জন্য এই মুহূর্তে কোনো বিশেষজ্ঞ ডাক্তারের পরামর্শ খুঁজে পাওয়া যায়নি।' : 'Could not find a specialist suggestion for your symptoms at this time.';
            }
        } else {
            $response['reply'] = ($lang === 'bn') ? 'আপনার বর্ণিত লক্ষণগুলো চিনতে পারিনি। অনুগ্রহ করে আরও বিস্তারিত বলুন।' : 'I could not recognize the symptoms you described. Please provide more details.';
        }
        break;
}

echo json_encode($response);
$conn->close();
?>
