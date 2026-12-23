<?php

namespace App\Enums;

/**
 * The two kinds of picture-and-text items staff publish: projects and news.
 */
enum PostType: string
{
    case Project = 'project';
    case News = 'news';

    /**
     * The address part used in the admin panel, e.g. admin/projects.
     */
    public function slug(): string
    {
        return match ($this) {
            self::Project => 'projects',
            self::News => 'news',
        };
    }

    public static function fromSlug(string $slug): self
    {
        return $slug === 'news' ? self::News : self::Project;
    }

    /**
     * The plural heading, e.g. "Projects".
     */
    public function plural(): string
    {
        return match ($this) {
            self::Project => 'Projects',
            self::News => 'News',
        };
    }

    /**
     * One item, e.g. "project" or "news item".
     */
    public function singular(): string
    {
        return match ($this) {
            self::Project => 'project',
            self::News => 'news item',
        };
    }

    /**
     * The public page listing them.
     */
    public function pageRoute(): string
    {
        return match ($this) {
            self::Project => 'projects',
            self::News => 'news',
        };
    }
}
