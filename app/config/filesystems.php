<?php

declare(strict_types=1);

// Files are read directly; no folder is offered to the browser by the framework.
return [
    'default' => 'local',
    'disks' => ['local' => ['driver' => 'local', 'root' => storage_path('app'), 'serve' => false, 'throw' => true]],
];
