<?php
declare(strict_types=1);
namespace Quint\Content;
use PDO;

final class Pages
{
    private PDO $db;
    public function __construct(PDO $db) { $this->db = $db; }

    public function published(string $locale, string $slug): ?array
    {
        $q = $this->db->prepare('SELECT p.id,p.page_key,t.locale,t.slug,t.title,t.body,t.seo_title,t.seo_description FROM pages p JOIN page_translations t ON p.id=t.page_id WHERE p.published=1 AND t.locale=? AND t.slug=?');
        $q->execute([$locale,$slug]);
        return $q->fetch() ?: null;
    }

    public function alternatives(int $id): array
    {
        $q = $this->db->prepare('SELECT t.locale,t.slug FROM page_translations t JOIN pages p ON p.id=t.page_id WHERE p.published=1 AND p.id=? AND t.title<>\'\'');
        $q->execute([$id]);
        return $q->fetchAll();
    }
}
