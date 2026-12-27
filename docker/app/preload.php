<?php

declare(strict_types=1);

/** FFI is blocked in web requests, except for the files loaded here: the interface to the Snowball library. */
$stemmer = '/srv/app/vendor/amaccis/php-stemmer/src';
foreach (['StemmerInterface', 'Enum/CharacterEncodingEnum', 'Exception/UnavailableAlgorithmException', 'Adapter/Libstemmer', 'Stemmer'] as $file) {
    require_once "$stemmer/$file.php";
}
