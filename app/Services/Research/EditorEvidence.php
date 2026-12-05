<?php

namespace App\Services\Research;

use App\Models\ResearchRequest;

class EditorEvidence
{
    public function reviewed(): array
    {
        return ResearchRequest::where('status', 'completed')->where('decision', 'ready_for_editorial')
            ->with(['claims' => fn ($query) => $query->where('is_active', true), 'claims.evidence'])
            ->latest('id')->limit(15)->get()->map(function (ResearchRequest $run): array {
                return [
                    'id' => $run->id,
                    'topic' => $run->topic,
                    'locale' => $run->locale,
                    'evidence' => $run->claims->flatMap->evidence->unique('id')->take(30)->values()->map(fn ($row) => [
                        'id' => $row->id,
                        'headline' => $row->title,
                        'url' => $row->url,
                        'excerpt' => $row->excerpt,
                        'publisher' => $row->provenance_json['name'] ?? null,
                        'published' => $row->published_at?->toAtomString(),
                        'retrieved' => $row->retrieved_at?->toAtomString(),
                        'flags' => $row->flags_json,
                        'fixture' => $row->provenance_json['simulated'] ?? false,
                        'ownership' => $row->provenance_json['ownership_group'] ?? null,
                    ])->all(),
                ];
            })->all();
    }
}
