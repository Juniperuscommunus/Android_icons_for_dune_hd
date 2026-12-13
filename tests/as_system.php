<?php
if(function_exists('posix_getuid')&&function_exists('posix_setuid')) {
    if(posix_getuid()===0){if(function_exists('posix_setgid'))posix_setgid(1000);if(!posix_setuid(1000))throw new Exception('Cannot enter system UID');}
    echo 'TEST_UID='.posix_getuid()."\n";
}
