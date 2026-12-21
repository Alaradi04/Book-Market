-- Preserve existing names, descriptions and slugs when re-running the seed.
INSERT INTO categories (name, slug)
SELECT seed.name, seed.slug FROM (
    SELECT 'Literature' AS name, 'literature' AS slug
    UNION ALL SELECT 'Novels', 'novels'
    UNION ALL SELECT 'Philosophy', 'philosophy'
    UNION ALL SELECT 'Science', 'science'
    UNION ALL SELECT 'Technology', 'technology'
    UNION ALL SELECT 'Programming', 'programming'
    UNION ALL SELECT 'History', 'history'
    UNION ALL SELECT 'Business', 'business'
    UNION ALL SELECT 'Academic textbooks', 'academic-textbooks'
    UNION ALL SELECT 'Religion', 'religion'
    UNION ALL SELECT 'Children''s books', 'childrens-books'
    UNION ALL SELECT 'Self-development', 'self-development'
    UNION ALL SELECT 'Other', 'other'
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM categories c WHERE c.slug = seed.slug OR c.name = seed.name
);
