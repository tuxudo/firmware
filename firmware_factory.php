<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Firmware_model::class, function (Faker\Generator $faker) {
    $machines = [
        ['model' => 'Mac15,6', 'hw' => 'J514sAP', 'rom' => '11881.81.4', 'latest' => '11881.81.4', 'ibridge' => '22.16.12081.0.0,0'],
        ['model' => 'Mac14,2', 'hw' => 'J413AP', 'rom' => '11881.61.3', 'latest' => '11881.81.4', 'ibridge' => '21.16.10072.0.0,0'],
        ['model' => 'MacBookPro18,1', 'hw' => 'J314sAP', 'rom' => '10151.140.19', 'latest' => '11881.81.4', 'ibridge' => '20.16.1056.0.0,0'],
        ['model' => 'Mac13,1', 'hw' => 'J314cAP', 'rom' => '11881.81.4', 'latest' => '11881.81.4', 'ibridge' => '22.16.12081.0.0,0'],
    ];
    $m = $faker->randomElement($machines);
    $romOutdated = $m['rom'] !== $m['latest'];

    return [
        'machine_model' => $m['model'],
        'boot_rom_version' => $m['rom'],
        'boot_rom_latest' => $m['latest'],
        'boot_rom_outdated' => $romOutdated ? 'True' : 'False',
        'hardware_model' => $m['hw'],
        'ibridge_version' => $m['ibridge'],
        'ibridge_latest' => $m['ibridge'],
        'ibridge_outdated' => 'False',
    ];
});
