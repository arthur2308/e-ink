<?php
// Creates a device model for a 400x300 1-bit e-paper display named "ss"
// and assigns it to the device with the same name.
//
// Usage: docker cp create-device-model.php larapaper-app-1:/tmp/
//        docker exec larapaper-app-1 php /tmp/create-device-model.php

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\DeviceModel;
use App\Models\Device;

// Create or update the device model
$model = DeviceModel::updateOrCreate(
    ['name' => 'ss'],
    [
        'label' => 'Small Screen (400x300)',
        'description' => 'Custom 400x300 1-bit e-paper display',
        'width' => 400,
        'height' => 300,
        'colors' => 2,
        'bit_depth' => 1,
        'scale_factor' => 1.0,
        'rotation' => 0,
        'offset_x' => 0,
        'offset_y' => 0,
        'mime_type' => 'image/png',
        'palette_id' => 1,
        'css_name' => 'ss',
        'css_variables' => [
            '--screen-w' => '400px',
            '--screen-h' => '300px',
            '--ui-scale' => '0.5',
            '--gap-scale' => '0.5',
        ],
        'published_at' => '2024-01-01 00:00:00',
        'source' => 'local',
    ]
);
echo "Device model created: id={$model->id} name={$model->name}\n";

// Assign to device named "ss"
$device = Device::where('name', 'ss')->first();
if ($device) {
    $device->device_model_id = $model->id;
    $device->save();
    echo "Assigned to device: id={$device->id} name={$device->name}\n";
} else {
    echo "No device named 'ss' found.\n";
}
