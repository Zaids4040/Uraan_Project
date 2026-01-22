<?php
if(isset($_FILES['demandFile']) && isset($_POST['forecastPeriod'])) {
    // 1. File Save Karo with new name based on forecast period
    $uploadDir = "uploads/";
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // 2. Forecast period ke hisaab se new file name set karo
    $newFileName = "";
    $forecastPeriod = $_POST['forecastPeriod'];
    
    if ($forecastPeriod === "Hourly (7 Days Only)") {
        $newFileName = "Pakistan_Hourly_Demand_FY2023_24.csv";
        $pythonScript = "python_scripts/hourly_forecast.py";
        $resultDir = "results/hourly/";
    } elseif ($forecastPeriod === "Daily") {
        $newFileName = "Pakistan_Hourly_Demand_FY2023_24.csv"; // Daily ke liye bhi yahi name?
        $pythonScript = "/home/ostores/public_html/hackathon/python_scripts/forecaste/daily/daily_forecast.py";
        $resultDir = "output/daily/";
    } elseif ($forecastPeriod === "Monthly") {
        $newFileName = "Pakistan_Monthly_Peak_Demand_NEPRAreport.csv";
        $pythonScript = "/home/ostores/public_html/hackathon/python_scripts/forecaste/monthly/monthlyforecaste.py";
        $resultDir = "output/monthly/";
    }
    
    // 3. File ko new name se save karo
    $uploadedFile = $uploadDir . $newFileName;
    move_uploaded_file($_FILES['demandFile']['tmp_name'], $uploadedFile);
    
    // Create result directory if not exists
    if (!file_exists($resultDir)) {
        mkdir($resultDir, 0777, true);
    }
    
    // 4. Python Script Run Karo
    $pythonPath   = "/opt/alt/python39/bin/python3.9"; // working python path
    $command = $pythonPath . " " . escapeshellarg($pythonScript) . " " . escapeshellarg($uploadedFile);
    $output  = shell_exec($command . " 2>&1"); // error bhi capture karega
    $message = '';
    if ($output === null) {
        echo "⚠️ Python script did not run.";
    } else {
        $message = 1;
    }

    
    // 5. Generated files ka path set karo (according to forecast period)
    $timestamp = time(); // Unique timestamp for each run
    $generatedFile1 = $resultDir . "forecast_result_" . $timestamp . ".csv";
    $generatedFile2 = $resultDir . "forecast_analysis_" . $timestamp . ".txt";
    
    // 6. Check karo ke files actually bani hain ya nahi
    $file1Exists = file_exists($generatedFile1);
    $file2Exists = file_exists($generatedFile2);
    
    // 7. Result Wapas Bhejo
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'status' => $message,
    ]);
    
} else {
    echo json_encode([
        'success' => false, 
        'error' => 'File or forecast period not received.'
    ]);
}
?>