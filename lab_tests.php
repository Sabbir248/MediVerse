<?php
include_once('includes/db_config.php');
include_once('includes/header.php');
$tests = $conn->query("SELECT * FROM lab_tests ORDER BY test_name ASC");
?>
<head>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* =======================================================
           Advanced & Beautiful Design for Select2 Dropdowns
           ======================================================= */

        /* Main selection box styling */
        .select2-container--default .select2-selection--single {
            border: 1px solid #dcdfe6 !important;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default .select2-search__field:focus {
            outline: none !important;
            border-color: #27ae60 !important;
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1) !important;
        }

        .select2-dropdown {
            border: 1px solid #e4e7ed !important;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1) !important;
        }

        .select2-search--dropdown {
            display: flex;
            padding: 8px;
        }

        .select2-search--dropdown .select2-search__field {
            flex-grow: 1;
            padding: 10px;
            border: 1px solid #dcdfe6 !important;
            border-radius: 6px;
            margin: 0 !important;
            width: 100% !important;
            box-sizing: border-box;
        }

        .select2-results__option {
            padding: 12px 15px;
            transition: background-color 0.2s;
            font-weight: 500;
        }

        .select2-results__option--highlighted[aria-selected] {
            background-color: #27ae60 !important;
            color: white !important;
        }

        .select2-results__option[aria-selected=true] {
            background-color: #f4f7f6;
            color: #2c3e50;
        }

        /* =======================================================
           Beautiful Lab Tests Page Design
           ======================================================= */

        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('image/lab.png') no-repeat center center;
            background-size: cover;
            opacity: 0.1;
            z-index: 1;
        }

        .page-header .container {
            position: relative;
            z-index: 2;
        }

        .page-header h1 {
            font-size: 42px;
            margin-bottom: 15px;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .page-header p {
            font-size: 20px;
            opacity: 0.9;
            margin: 0;
        }

        .booking-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .booking-form-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 40px;
            position: relative;
            overflow: hidden;
        }

        .booking-form-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #27ae60, #2ecc71, #27ae60);
            background-size: 200% 100%;
            animation: gradientShift 3s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .booking-form-card h3 {
            text-align: center;
            color: #2c3e50;
            font-size: 28px;
            margin-bottom: 30px;
            font-weight: 700;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #34495e;
            font-size: 16px;
        }

        .form-group i {
            position: absolute;
            right: 15px;
            top: 45px;
            color: #27ae60;
            font-size: 18px;
            pointer-events: none;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container--default .select2-selection--single {
            height: 50px !important;
            border: 2px solid #e0e0e0 !important;
            border-radius: 10px !important;
            background: #f8f9fa !important;
            transition: all 0.3s ease !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 46px !important;
            padding-left: 15px !important;
            color: #2c3e50 !important;
            font-weight: 500 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #7f8c8d !important;
        }

        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #27ae60 !important;
            box-shadow: 0 0 0 4px rgba(39, 174, 96, 0.1) !important;
            background: white !important;
        }

        .test-price-display {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin: 30px 0;
            box-shadow: 0 10px 20px rgba(39, 174, 96, 0.2);
        }

        .test-price-display h4 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
        }

        .test-price-display span {
            font-size: 32px;
            font-weight: 700;
            display: block;
            margin-top: 5px;
        }

        .btn-confirm-booking {
            width: 100%;
            padding: 18px;
            font-size: 18px;
            font-weight: 700;
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-confirm-booking::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-confirm-booking:hover::before {
            left: 100%;
        }

        .btn-confirm-booking:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(39, 174, 96, 0.4);
        }

        .btn-confirm-booking:active {
            transform: translateY(0);
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .page-header {
                padding: 40px 0;
            }

            .page-header h1 {
                font-size: 32px;
            }

            .page-header p {
                font-size: 16px;
            }

            .booking-form-card {
                padding: 25px;
                border-radius: 15px;
            }

            .booking-form-card h3 {
                font-size: 24px;
            }

            .test-price-display {
                padding: 15px;
            }

            .test-price-display span {
                font-size: 24px;
            }
        }
    </style>
</head>
<main>
    <section class="page-header"><div class="container"><h1>ল্যাব টেস্ট বুকিং</h1><p>আপনার প্রয়োজনীয় ল্যাব টেস্টের জন্য অনলাইনে আবেদন করুন।</p></div></section>
    <div class="booking-container">
        <div class="booking-form-card">
            <h3>টেস্টের জন্য আবেদন করুন</h3>
            <form id="lab-booking-form" action="book_lab_test.php" method="POST">
                <div class="form-group">
                    <label>কোন টেস্টটি করাতে চান?</label>
                    <select name="test_id" id="test_select" required>
                        <option value=""></option>
                        <?php while($test = $tests->fetch_assoc()): ?>
                            <option value="<?= $test['id'] ?>" data-price="<?= $test['price'] ?>"><?= htmlspecialchars($test['test_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>কোথায় টেস্ট করাতে চান?</label>
                    <select name="branch_id" id="branch_select" required disabled><option>আগে টেস্ট নির্বাচন করুন</option></select>
                </div>
                <div class="form-group">
                    <label>কোন তারিখে করাতে চান?</label>
                    <select name="appointment_date" id="date_select" required disabled><option>আগে শাখা নির্বাচন করুন</option></select>
                </div>
                <div class="form-group">
                    <h4>নির্বাচিত টেস্টের মূল্য: <span id="test_price">৳0</span></h4>
                </div>
                <button type="submit" class="btn btn-confirm-booking">আবেদন করুন</button>
            </form>
        </div>
    </div>
</main>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#test_select').select2({ placeholder: "টেস্ট খুঁজুন বা নির্বাচন করুন", allowClear: true });
    $('#branch_select').select2({ placeholder: "হাসপাতাল/শাখা নির্বাচন করুন" });
    $('#date_select').select2({ placeholder: "তারিখ নির্বাচন করুন" });

    $('#test_select').on('change', function() {
        const testId = $(this).val();
        const price = $(this).find(':selected').data('price') || 0;
        $('#test_price').text('৳' + price);
        $('#branch_select').prop('disabled', true).html('<option>লোড হচ্ছে...</option>');
        $('#date_select').prop('disabled', true).html('<option>আগে শাখা নির্বাচন করুন</option>');

        if (testId) {
            $.get('ajax_handler.php', { action: 'find_branches_for_test', test_id: testId }, function(data) {
                let options = '<option value="">-- শাখা নির্বাচন করুন --</option>';
                if(data.length > 0) {
                    data.forEach(branch => {
                        options += `<option value="${branch.id}">${branch.name}</option>`;
                    });
                } else {
                    options = '<option value="">এই টেস্টটি কোনো শাখায় উপলব্ধ নেই</option>';
                }
                $('#branch_select').html(options).prop('disabled', false);
            }, 'json');
        }
    });

    $('#branch_select').on('change', function() {
        const branchId = $(this).val();
        $('#date_select').prop('disabled', true).html('<option>লোড হচ্ছে...</option>');
        if (branchId) {
            $.get('ajax_handler.php', { action: 'find_dates_for_lab', branch_id: branchId }, function(data) {
                let options = '<option value="">-- তারিখ নির্বাচন করুন --</option>';
                if(data.length > 0) {
                    data.forEach(date => {
                        options += `<option value="${date.value}">${date.name}</option>`;
                    });
                } else {
                    options = '<option value="">এই শাখায় কোনো উপলব্ধ শিডিউল নেই</option>';
                }
                $('#date_select').html(options).prop('disabled', false);
            }, 'json');
        }
    });
});
</script>
<?php include_once('includes/footer.php'); ?>
