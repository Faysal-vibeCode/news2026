<?php

namespace Tests\Support;

use App\Services\Research\SourceCredibility;

class EditorialFixtures
{
    public static function credibility(): array
    {
        $result = ['credibility_confirm' => 'yes'];
        foreach (SourceCredibility::FIELDS as $key => $label) {
            $result['credibility_'.$key] = 'Synthetic QA assessment: '.$label.'. No real publisher approval.';
        }

        return $result;
    }
}
