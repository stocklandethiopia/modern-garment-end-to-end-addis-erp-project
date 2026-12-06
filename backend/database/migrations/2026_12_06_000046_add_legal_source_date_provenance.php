<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE public.regulatory_legal_source_discovery_items
                ADD COLUMN IF NOT EXISTS source_published_on date NULL,
                ADD COLUMN IF NOT EXISTS source_listed_on date NULL,
                ADD COLUMN IF NOT EXISTS source_listing_url text NULL,
                ADD COLUMN IF NOT EXISTS source_publication_reference text NULL
            SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE public.regulatory_legal_source_discovery_items
                ADD CONSTRAINT regulatory_legal_source_publication_pair_check
                    CHECK ((source_published_on IS NULL) = (source_publication_reference IS NULL)),
                ADD CONSTRAINT regulatory_legal_source_listing_pair_check
                    CHECK ((source_listed_on IS NULL) = (source_listing_url IS NULL))
            SQL);

        DB::statement(<<<'SQL'
            COMMENT ON COLUMN public.regulatory_legal_source_discovery_items.source_published_on IS
                'Publication/effective date stated by the underlying legal instrument or official Gazette; distinct from a later authority index listing date.'
            SQL);
        DB::statement(<<<'SQL'
            COMMENT ON COLUMN public.regulatory_legal_source_discovery_items.source_listed_on IS
                'Date the competent authority register/index records the source; not a substitute for the instrument publication or effective date.'
            SQL);
        DB::statement(<<<'SQL'
            COMMENT ON COLUMN public.regulatory_legal_source_discovery_items.source_listing_url IS
                'HTTPS authority register/index URL supporting the source-listing date; it does not prove source-byte capture or legal validity.'
            SQL);
        DB::statement(<<<'SQL'
            COMMENT ON COLUMN public.regulatory_legal_source_discovery_items.source_publication_reference IS
                'Human-readable Gazette/publication issue and page reference supporting source_published_on.'
            SQL);

        DB::statement(<<<'SQL'
            GRANT INSERT (source_published_on, source_listed_on, source_listing_url, source_publication_reference)
                ON TABLE public.regulatory_legal_source_discovery_items TO app_runtime
            SQL);
        DB::statement(<<<'SQL'
            GRANT SELECT (source_published_on, source_listed_on, source_listing_url, source_publication_reference)
                ON TABLE public.regulatory_legal_source_discovery_items TO app_runtime
            SQL);
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            REVOKE INSERT (source_published_on, source_listed_on, source_listing_url, source_publication_reference)
                ON TABLE public.regulatory_legal_source_discovery_items FROM app_runtime
            SQL);
        DB::statement(<<<'SQL'
            REVOKE SELECT (source_published_on, source_listed_on, source_listing_url, source_publication_reference)
                ON TABLE public.regulatory_legal_source_discovery_items FROM app_runtime
            SQL);
        DB::statement(<<<'SQL'
            ALTER TABLE public.regulatory_legal_source_discovery_items
                DROP CONSTRAINT IF EXISTS regulatory_legal_source_publication_pair_check,
                DROP CONSTRAINT IF EXISTS regulatory_legal_source_listing_pair_check,
                DROP COLUMN IF EXISTS source_published_on,
                DROP COLUMN IF EXISTS source_listed_on,
                DROP COLUMN IF EXISTS source_listing_url,
                DROP COLUMN IF EXISTS source_publication_reference
            SQL);
    }
};
