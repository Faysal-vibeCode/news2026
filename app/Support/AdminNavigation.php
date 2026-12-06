<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\Gate;

final class AdminNavigation
{
    public static function groups(): array
    {
        $groups = [
            [
                ['Dashboard', 'table-cells-large', [
                    ['Statistics', 'chart-column', 'admin.statistics'],
                    ['Reports', 'file-lines', 'admin.reports', ['viewAny', Article::class]],
                    ['Analyze Report', 'chart-line', 'admin.analysis'],
                ]],
            ],
            [
                ['AI & News Room', 'pen-nib', 'admin.news-editor.create', 'articles.manage', 'admin.news-editor.*'],
                ['All Post', 'newspaper', 'admin.articles.index', ['viewAny', Article::class], 'admin.articles.*'],
                ['Research Room', 'database', 'admin.research.index', 'ai.manage', ['admin.research.*', 'admin.automation.*']],
            ],
            [
                ['AI Config', 'microchip', 'admin.ai.providers.index', 'ai.manage', 'admin.ai.*'],
                ['Social Share Config', 'share-nodes', 'admin.social.index', 'social.manage', 'admin.social.*'],
                ['SEO & AI', 'magnifying-glass-chart', 'admin.settings.seo', 'settings.manage', 'admin.settings.seo*'],
            ],
            [
                ['User & Access', 'user-lock', [
                    ['Access & Permissions', 'user-shield', 'admin.security.permissions', 'settings.manage'],
                    ['Password Security', 'lock', 'admin.password.edit', null, 'admin.password.*'],
                ]],
                ['Settings', 'gear', [
                    ['Company Name', 'building', 'admin.settings.company', 'settings.manage', 'admin.settings.company*'],
                    ['Footer', 'link', 'admin.settings.footer', 'settings.manage', 'admin.settings.footer*'],
                    ['Logo', 'image', 'admin.settings.logo', 'settings.manage', 'admin.settings.logo*'],
                    ['Legal Pages', 'scale-balanced', 'admin.settings.legal', 'pages.manage', ['admin.settings.legal', 'admin.pages.*']],
                    ['Global Language', 'globe', 'admin.settings.language', 'settings.manage', 'admin.settings.language*'],
                ]],
            ],
            [
                ['Visit News Page', 'arrow-up-right-from-square', 'home'],
                ['Logout', 'right-from-bracket', 'admin.logout'],
                ['Help', 'circle-question', 'admin.help'],
            ],
        ];

        return array_map(self::visible(...), $groups);
    }

    public static function matches(string $term): array
    {
        $matches = [];
        foreach (self::groups() as $group) {
            foreach ($group as [$label, $icon, $destination]) {
                $entries = is_array($destination) ? $destination : [[$label, $icon, $destination]];
                foreach ($entries as [$item, , $route]) {
                    if ($route !== 'admin.logout' && str_contains(mb_strtolower($label.' '.$item), $term)) {
                        $matches[$route] = $item;
                    }
                }
            }
        }

        return $matches;
    }

    public static function active(string $route, string|array|null $pattern = null): bool
    {
        return request()->routeIs(...(array) ($pattern ?? $route));
    }

    private static function visible(array $entries): array
    {
        $visible = [];
        foreach ($entries as $entry) {
            [$label, $icon, $target, $ability, $pattern] = $entry + [3 => null, 4 => null];
            if (is_array($target)) {
                $children = self::visible($target);
                if ($children !== []) {
                    $visible[] = [$label, $icon, $children, null];
                }

                continue;
            }

            if ($ability === null || Gate::allows(is_array($ability) ? $ability[0] : $ability, is_array($ability) ? $ability[1] : [])) {
                $visible[] = [$label, $icon, $target, $pattern];
            }
        }

        return $visible;
    }
}
