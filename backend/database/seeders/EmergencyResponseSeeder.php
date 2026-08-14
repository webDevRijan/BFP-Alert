<?php

namespace Database\Seeders;

use App\Models\EmergencyResponse;
use Illuminate\Database\Seeder;

class EmergencyResponseSeeder extends Seeder
{
    public function run(): void
    {
        $responses = [
            [
                'intent' => 'person_trapped',
                'language' => 'en',
                'priority' => 100,
                'trigger_phrases' => [
                    'i am trapped',
                    'we are trapped',
                    'trapped inside',
                    'cannot get out',
                    'cant get out',
                    'no safe exit',
                ],
                'response' => 'This may be a life-threatening emergency. Call 911 immediately if you can. Move away from flames and heavy smoke, close a door between you and the fire when safe, and signal rescuers from a window or another visible opening. Do not hide and do not move back toward the fire.',
                'actions' => [
                    ['type' => 'call', 'label' => 'Call 911', 'value' => '911'],
                ],
            ],
            [
                'intent' => 'person_trapped',
                'language' => 'fil',
                'priority' => 100,
                'trigger_phrases' => [
                    'na trap ako',
                    'na trap kami',
                    'nakulong kami',
                    'hindi makalabas',
                    'walang ligtas na labasan',
                ],
                'response' => 'Maaaring agarang panganib ito sa buhay. Tumawag agad sa 911 kung kaya. Lumayo sa apoy at makapal na usok, isara ang pinto sa pagitan ninyo at ng apoy kung ligtas, at magbigay ng senyas sa mga rescuer mula sa bintana o ibang nakikitang bukasan. Huwag magtago at huwag bumalik patungo sa apoy.',
                'actions' => [
                    ['type' => 'call', 'label' => 'Tumawag sa 911', 'value' => '911'],
                ],
            ],
            [
                'intent' => 'active_fire',
                'language' => 'en',
                'priority' => 90,
                'trigger_phrases' => [
                    'there is a fire',
                    'theres a fire',
                    'my house is on fire',
                    'our house is on fire',
                    'house is burning',
                    'fire inside the house',
                    'flames are spreading',
                    'heavy smoke inside',
                ],
                'response' => 'This may be an active fire emergency. Leave through the nearest safe exit now. Stay low if there is smoke. Once outside, stay outside and call 911 or your local BFP station. Do not return inside until fire authorities say it is safe.',
                'actions' => [
                    ['type' => 'call', 'label' => 'Call 911', 'value' => '911'],
                    ['type' => 'report', 'label' => 'Open incident report'],
                ],
            ],
            [
                'intent' => 'active_fire',
                'language' => 'fil',
                'priority' => 90,
                'trigger_phrases' => [
                    'may sunog',
                    'may apoy sa bahay',
                    'nasusunog ang bahay',
                    'nasusunog bahay namin',
                    'kumakalat ang apoy',
                    'makapal ang usok sa loob',
                ],
                'response' => 'Maaaring aktuwal na sunog ito. Lumabas agad gamit ang pinakamalapit na ligtas na daan. Yumuko o gumapang nang mababa kung may usok. Kapag nasa labas na, manatili sa labas at tumawag sa 911 o sa lokal na BFP. Huwag bumalik sa loob hangga’t hindi sinasabing ligtas ng mga awtoridad.',
                'actions' => [
                    ['type' => 'call', 'label' => 'Tumawag sa 911', 'value' => '911'],
                    ['type' => 'report', 'label' => 'Buksan ang incident report'],
                ],
            ],
        ];

        foreach ($responses as $response) {
            EmergencyResponse::query()->updateOrCreate(
                [
                    'intent' => $response['intent'],
                    'language' => $response['language'],
                ],
                [
                    ...$response,
                    'is_active' => true,
                ]
            );
        }
    }
}
