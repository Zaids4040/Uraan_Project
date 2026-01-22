<?php
if (isset($_POST['folder'])) {
    $folder = $_POST['folder'];

    function deleteFolder($dir) {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = "$dir/$file";
            if (is_dir($path)) {
                deleteFolder($path); // recursive call
            } else {
                unlink($path); // delete file
            }
        }
        rmdir($dir); // delete empty folder
    }

    deleteFolder($folder);

    echo 1;
}
?>
