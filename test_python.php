<?php
$possible = [
    "/usr/bin/python3.9",
    "/usr/local/bin/python3.9",
    "/opt/alt/python39/bin/python3.9",
    "/opt/alt/python313/bin/python3.13",
    "/usr/bin/python3",
    "/usr/bin/python",
];

foreach ($possible as $path) {
    if (file_exists($path)) {
        echo $path . " => " . shell_exec($path . " --version 2>&1") . "<br>";
    }
}
?>
