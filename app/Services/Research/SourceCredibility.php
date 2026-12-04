<?php

namespace App\Services\Research;

use App\Models\User;

class SourceCredibility
{
    public const FIELDS = ['identity' => 'Publisher identity evidence', 'ownership' => 'Ownership and reporting origin evidence', 'editorial_process' => 'Editorial responsibility and expertise', 'corrections' => 'Correction and update practices', 'primary_access' => 'Access to primary material and limitations', 'reuse_permission' => 'Public access and content reuse permission'];

    public function assess(array $data, User $actor): array
    {
        $criteria = [];
        foreach (self::FIELDS as $key => $label) {
            $criteria[$key] = trim($data['credibility_'.$key] ?? '');
        }
        $reviewed = ($data['credibility_confirm'] ?? '') === 'yes' && ! in_array('', $criteria, true);

        return ['status' => $reviewed ? 'reviewed' : 'not_assessed', 'criteria' => $criteria, 'reviewed_by' => $reviewed ? $actor->id : null, 'reviewed_at' => $reviewed ? now()->utc()->toAtomString() : null, 'limitation' => 'Transparent human assessment, not a reliability score or guarantee.'];
    }

    public function eligible(?array $assessment): bool
    {
        if (($assessment['status'] ?? '') !== 'reviewed' || empty($assessment['reviewed_by'])) {
            return false;
        }
        foreach (self::FIELDS as $key => $label) {
            if (empty($assessment['criteria'][$key])) {
                return false;
            }
        }

        return true;
    }
}
