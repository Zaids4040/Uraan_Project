<?php
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);


function checkFileExists($filePath) {
    if (file_exists($filePath)) {
        return true;
    } else {
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if(isset($_POST['emission']) && $_POST['emission'] != '' && checkFileExists('uploads/energy/upload1.csv') && checkFileExists('uploads/energy/upload2.csv') && checkFileExists('uploads/energy/upload3.csv'))
    {
        $pythonScript = "/home/ostores/public_html/hackathon/python_scripts/energy/script.py";
        $pythonPath   = "/opt/alt/python39/bin/python3.9";
        
        // Take emission factor from user (e.g. $_POST or $_GET). Example default:
        $emission_factor = isset($_POST['emission']) ? $_POST['emission'] : "0.45";
        $solar_capacity    = isset($_POST['solar_capacity']) ? $_POST['solar_capacity'] : "5000.0";
        $wind_capacity     = isset($_POST['wind_capacity']) ? $_POST['wind_capacity'] : "1800.0";
        
        // Pass emission factor as command-line argument
        $command = $pythonPath . " " . escapeshellarg($pythonScript) . " " . escapeshellarg($emission_factor) . " " . escapeshellarg($solar_capacity) . " " . escapeshellarg($wind_capacity);
        
        // run and capture stdout+stderr
        $output  = shell_exec($command . " 2>&1");
        $message = 0;
        if ($output === null) {
            echo "⚠️ Python script did not run.";
        } else {
            $message =1;
        }
        echo json_encode([
            'success' => true, 
            'message' => $message
        ]);
        exit;
    }
    $uploadDir = 'uploads/energy/';
    
    // Create uploads/energy directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            echo json_encode(['success' => false, 'message' => 'Failed to create upload directory']);
            exit;
        }
    }
    
    $response = ['success' => false, 'message' => ''];
    
    try {
        // Check if all required files are present
        $requiredFiles = ['demand_file', 'renewables_file', 'energy_file'];
        $uploadedFiles = [];
        
        foreach ($requiredFiles as $fileKey) {
            if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Missing or invalid file: {$fileKey}");
            }
            
            // Validate file type (CSV)
            $fileType = $_FILES[$fileKey]['type'];
            $fileExtension = strtolower(pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION));
            
            if ($fileExtension !== 'csv' && $fileType !== 'text/csv') {
                throw new Exception("Invalid file type for {$fileKey}. Only CSV files are allowed.");
            }
        }
        
        // Process and rename files
        $fileMappings = [
            'demand_file' => 'upload1.csv',
            'renewables_file' => 'upload2.csv', 
            'energy_file' => 'upload3.csv'
        ];
        
        $successfulUploads = [];
        
        foreach ($fileMappings as $originalKey => $newName) {
            $tempFilePath = $_FILES[$originalKey]['tmp_name'];
            $newFilePath = $uploadDir . $newName;
            
            // Check if file was uploaded successfully
            if (!is_uploaded_file($tempFilePath)) {
                throw new Exception("File upload failed for {$originalKey}");
            }
            
            // Move and rename the file
            if (move_uploaded_file($tempFilePath, $newFilePath)) {
                $successfulUploads[$originalKey] = $newName;
                
                // Set proper permissions (optional)
                chmod($newFilePath, 0644);
            } else {
                throw new Exception("Failed to move uploaded file: {$originalKey}");
            }
        }
        
        $response['success'] = true;
        $response['message'] = 'All files uploaded successfully';
        $response['uploaded_files'] = $successfulUploads;
        $response['upload_directory'] = $uploadDir;
        
        
        //Python Execution
        $pythonScript = "/home/ostores/public_html/hackathon/python_scripts/energy/script.py";
        $pythonPath   = "/opt/alt/python39/bin/python3.9";
        
        // Take emission factor from user (e.g. $_POST or $_GET). Example default:
        $emission_factor = isset($_POST['emission']) ? $_POST['emission'] : "0.45";
        $solar_capacity    = isset($_POST['solar_capacity']) ? $_POST['solar_capacity'] : "5000.0";
        $wind_capacity     = isset($_POST['wind_capacity']) ? $_POST['wind_capacity'] : "1800.0";
        
        // Pass emission factor as command-line argument
        $command = $pythonPath . " " . escapeshellarg($pythonScript) . " " . escapeshellarg($emission_factor) . " " . escapeshellarg($solar_capacity) . " " . escapeshellarg($wind_capacity);
        
        // run and capture stdout+stderr
        $output  = shell_exec($command . " 2>&1");
        $message = 0;
        if ($output === null) {
            echo "⚠️ Python script did not run.";
        } else {
            $message =1;
        }


    
    
    
        
    } catch (Exception $e) {
        // Clean up any partially uploaded files
        if (isset($successfulUploads)) {
            foreach ($successfulUploads as $newName) {
                $filePath = $uploadDir . $newName;
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
            }
        }
        
        $response['message'] = $e->getMessage();
        $response['error_code'] = 'UPLOAD_ERROR';
    }
    
    echo json_encode($response);
    
} else {
    // If not POST request
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method. Only POST requests are allowed.'
    ]);
}
?>