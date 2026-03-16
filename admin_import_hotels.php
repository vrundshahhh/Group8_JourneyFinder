<?php
// admin_import_hotels.php
session_start();
require 'db.php';
require 'header.php';

$message = '';
$error = '';
$inserted_count = 0;
$failed_rows = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        $error = "Invalid format. Please upload a .csv file.";
    } else {
        if (($handle = fopen($file['tmp_name'], "r")) !== FALSE) {
            
            // Read headers
            $headers = fgetcsv($handle, 10000, ",");
            // Remove BOM and whitespace
            $headers = array_map(function($h) { return trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h)); }, $headers);
            $h_map = array_flip($headers);
            
            $stmt = $pdo->prepare("INSERT INTO hotels (name, city, description, base_price, primary_image, star_rating, amenities) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $row_num = 1;
            while (($row = fgetcsv($handle, 10000, ",")) !== FALSE) {
                $row_num++;
                
                // Skip empty rows
                if (empty($row) || !isset($h_map['Hotel_Name']) || empty($row[$h_map['Hotel_Name']])) {
                    continue;
                }

                // Map specific columns from your uploaded CSV
                $name = $row[$h_map['Hotel_Name']];
                $city = isset($h_map['City']) ? $row[$h_map['City']] : 'India';
                
                // Clean the rating and price
                $raw_rating = isset($h_map['Hotel_Rating']) ? $row[$h_map['Hotel_Rating']] : '5.0';
                $rating = (float)preg_replace('/[^0-9.]/', '', $raw_rating);
                
                $raw_price = isset($h_map['Hotel_Price']) ? $row[$h_map['Hotel_Price']] : '5000';
                $price = (float)preg_replace('/[^0-9.]/', '', $raw_price);
                
                // Combine Feature_1 to Feature_9 into a single amenities string
                $features = [];
                for ($i = 1; $i <= 9; $i++) {
                    $feat_key = "Feature_$i";
                    if (isset($h_map[$feat_key]) && !empty($row[$h_map[$feat_key]]) && $row[$h_map[$feat_key]] !== '0') {
                        $features[] = $row[$h_map[$feat_key]];
                    }
                }
                $amenities = !empty($features) ? implode(', ', $features) : 'Luxury Amenities';

                // Auto-generate missing data (since your CSV doesn't have descriptions or images)
                $desc = "Experience ultimate luxury at $name, located in the heart of " . ucfirst($city) . ". Highly rated by guests for its exquisite service and premium comfort.";
                $image = "https://images.unsplash.com/photo-1542314831-c6a4d27ce006?q=80&w=1000"; // Fallback luxury image

                try {
                    $stmt->execute([$name, $city, $desc, $price, $image, $rating, $amenities]);
                    $inserted_count++;
                } catch (PDOException $e) {
                    $failed_rows[] = "Row $row_num ($name): " . $e->getMessage();
                }
            }
            fclose($handle);
            
            if ($inserted_count > 0) {
                $message = "Success! Inserted $inserted_count properties from your dataset.";
            } else {
                $error = "Import failed. No rows were inserted. Check the error log.";
            }
        } else {
            $error = "Unable to read the file.";
        }
    }
}
?>

<style>
    .import-wrapper { max-width: 1000px; margin: 0 auto; padding-bottom: 100px; }
    .import-card { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 16px; padding: 60px; text-align: center; }
    
    .file-upload-box { border: 2px dashed var(--gold-dim); padding: 50px 30px; border-radius: 12px; margin-bottom: 30px; background: rgba(212,175,55,0.02); cursor: pointer; position: relative; transition: 0.4s; }
    .file-upload-box:hover { border-color: var(--gold-primary); background: rgba(212,175,55,0.05); }
    .file-upload-box input[type="file"] { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
    
    .btn-import { background: var(--gold-primary); color: #000; border: none; padding: 18px 50px; border-radius: 8px; font-weight: 700; text-transform: uppercase; font-size: 1.1rem; cursor: pointer; transition: 0.4s; }
    .btn-import:hover { background: #fff; transform: translateY(-2px); }
    
    .alert-success { background: rgba(40, 167, 69, 0.1); border: 1px solid #28a745; color: #28a745; padding: 20px; border-radius: 8px; margin-bottom: 30px; font-weight: bold; }
    .error-log { background: rgba(255, 77, 77, 0.1); border: 1px solid #ff4d4d; color: #ff4d4d; padding: 20px; border-radius: 8px; margin-bottom: 30px; text-align: left; font-size: 0.85rem; max-height: 200px; overflow-y: auto; }
</style>

<div class="import-wrapper top-spacer reveal-up">
    <h2 style="font-family: var(--font-display); font-size: 3.5rem; text-align: center; margin-bottom: 10px;">Dataset Importer</h2>
    <p style="text-align: center; color: var(--gold-primary); margin-bottom: 40px; text-transform: uppercase; letter-spacing: 2px;">Optimized for google_hotel_data_clean_v2.csv</p>

    <div class="import-card">
        <?php if($message): ?>
            <div class="alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div style="color: #ff4d4d; margin-bottom: 20px;"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if(!empty($failed_rows)): ?>
            <div class="error-log">
                <strong>MySQL Rejected These Rows:</strong><br>
                <?php foreach($failed_rows as $err) echo htmlspecialchars($err) . "<br>"; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="file-upload-box">
                <i class="ri-file-excel-2-line" style="font-size: 4rem; color: var(--gold-primary);"></i>
                <h3 style="color: #fff; margin-top: 15px;">Select CSV File</h3>
                <input type="file" name="csv_file" accept=".csv" required>
            </div>
            <button type="submit" class="btn-import">Import to Database</button>
        </form>
    </div>
</div>

<?php require 'footer.php'; ?>