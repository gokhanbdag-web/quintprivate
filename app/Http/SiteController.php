<?php
declare(strict_types=1);
namespace Quint\Http;
use Quint\Content\Pages;
use Quint\Core\Http;
use Quint\Core\Locale;

final class SiteController
{
    private Pages $pages;
    public function __construct(Pages $pages) { $this->pages = $pages; }

    public function handle(string $path): void
    {
        [$locale,$slug] = Locale::resolve($path);
        if ($slug === null || !($page = $this->pages->published($locale,$slug))) {
            Http::fail(404);
            return;
        }
        View::render('page', ['title'=>$page['seo_title'] ?: $page['title'], 'description'=>$page['seo_description'], 'page'=>$page, 'alternatives'=>$this->pages->alternatives((int)$page['id'])], $locale);
    }
}
