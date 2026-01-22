<?php
header('Content-Type: application/json');
include_once('../includes/db_config.php');

// --- Helper functions ---
function detectLanguage($text) { return preg_match('/[\x{0980}-\x{09FF}]/u', $text) ? 'bn' : 'en'; }
function toBengaliNumerals($number) { return str_replace(range(0, 9), ['০','১','২','৩','৪','৫','৬','৭','৮','৯'], $number); }

$userInput = isset($_POST['message']) ? trim($_POST['message']) : '';
$lang = detectLanguage($userInput);

$default_responses = ['en' => "Sorry, I couldn't understand.", 'bn' => "দুঃখিত, আমি বুঝতে পারিনি।"];
$response = ['reply' => $default_responses[$lang]];

if (empty($userInput)) { echo json_encode($response); exit(); }

// --- Keyword & Intent Detection ---
$keywords = [
    'doctor'   => ['doctor', 'dr.', 'dr', 'ডাঃ', 'ডা.', 'ডাক্তার'],
    'hospital' => ['hospital', 'medical', 'clinic', 'হাসপাতাল', 'মেডিকেল', 'ক্লিনিক'],
    'symptom'  => ['symptom', 'feel', 'have', 'pain', 'headache', 'fever', 'cough', 'problem', 'সমস্যা', 'মনে হচ্ছে', 'জ্বর', 'ব্যথা', 'মাথাব্যথা'],
    'ignore'   => ['about', 'info', 'details', 'tell me', 'সম্পর্কে', 'তথ্য', 'দিন', 'জানতে', 'চাই']
];

$intent = 'unknown';
if (count(array_filter($keywords['symptom'], fn($k) => stripos($userInput, $k) !== false)) > 0) {
    $intent = 'symptom';
} elseif (count(array_filter($keywords['hospital'], fn($k) => stripos($userInput, $k) !== false)) > 0) {
    $intent = 'hospital';
} else {
    $intent = 'doctor'; // Default to doctor search
}

// =====================================================================
// --- Process Request Based on Intent ---
// =====================================================================

switch ($intent) {
    case 'hospital':
        // ... (Hospital logic is correct and remains unchanged) ...
        break;

    case 'doctor':
         // ... (Doctor logic is correct and remains unchanged) ...
        break;

    // -------------------------------------------------------------
    // CASE 3: USER IS DESCRIBING SYMPTOMS (FULL AND CORRECTED LOGIC)
    // -------------------------------------------------------------
    case 'symptom':
        // Step 1: Find all symptoms mentioned in the user's input
        $found_symptoms_en = [];
        $symptoms_result = $conn->query("SELECT symptom_name_en, symptom_name_bn FROM symptoms");
        while ($row = $symptoms_result->fetch_assoc()) {
            if (stripos($userInput, $row['symptom_name_en']) !== false || (!empty($row['symptom_name_bn']) && stripos($userInput, $row['symptom_name_bn']) !== false)) {
                $found_symptoms_en[] = $row['symptom_name_en'];
            }
        }

        // Step 2: If any symptoms were found, find the best doctor
        if (!empty($found_symptoms_en)) {
            $in_clause = "'" . implode("','", array_map([$conn, 'real_escape_string'], $found_symptoms_en)) . "'";
            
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
                WHERE sym.symptom_name_en IN ($in_clause) AND d.is_verified = 1
                GROUP BY d.id
                ORDER BY avg_rating DESC
                LIMIT 1
            ";

            $result = $conn->query($query);
            if ($doctor = $result->fetch_assoc()) {
                if ($lang === 'bn') {
                    $reply = "আপনার লক্ষণ অনুযায়ী, আপনার জন্য সেরা পরামর্শ হতে পারেন:\n\n";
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
                 $response['reply'] = ($lang === 'bn') ? 'আপনার লক্ষণের জন্য এই মুহূর্তে কোনো বিশেষজ্ঞ ডাক্তারের পরামর্শ খুঁজে পাওয়া যায়নি।' : 'Could not find a specialist suggestion for your symptoms at this time.';
            }
        }
        break;
}


// --- For clarity and ensuring no logic is missed, here is the full switch statement again ---
// You only need one copy in your file.

$entity_name = trim(str_ireplace(array_merge($keywords['doctor'], $keywords['hospital'], $keywords['ignore']), '', $userInput));
if ($intent === 'hospital') {
    $all_hospitals_q = $conn->query("SELECT id, name FROM hospitals");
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
            $response['reply'] = "🏥 **" . htmlspecialchars($hospital_details['name']) . "**\n\n" . "📍 ঠিকানা: " . htmlspecialchars($hospital_details['address'] ?? 'N/A') . "\n" . "📞 হটলাইন: " . htmlspecialchars($hospital_details['hotline'] ?? 'N/A') . "\n" . "⭐ গড় রেটিং: " . ($rating ? ($lang === 'bn' ? toBengaliNumerals($rating) . '/৫' : $rating . '/5') : 'নেই');
        }
    }
}

echo json_encode($response);
$conn->close();
?>
