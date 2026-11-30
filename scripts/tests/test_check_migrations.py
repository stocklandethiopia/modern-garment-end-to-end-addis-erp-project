import importlib.util
import os
import tempfile
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
SPEC = importlib.util.spec_from_file_location(
    "check_migrations", os.path.join(HERE, "..", "check-migrations.py")
)
cm = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(cm)

GOOD = """<?php
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM public.t WHERE a IS NULL) THEN
        RAISE EXCEPTION 'bad';
    END IF;
END $$;
SQL);
    }
};
"""
CORRUPT = GOOD.replace("DO $$\nBEGIN", "DO $\nBEGIN", 1).replace(
    "END IF;\nEND $$;", "END IF;\nEND $;", 1
)
CUSTOM_TAG = """<?php
return new class extends Migration {
    public function up(): void {
        DB::unprepared(<<<'SQL'
CREATE FUNCTION f() RETURNS void AS $func$
BEGIN
    PERFORM 'text with $$ inside is only text';
END
$func$ LANGUAGE plpgsql;
SQL);
    }
};
"""
SQL_WITH_COMMENTS_AND_LITERALS = """<?php
return new class extends Migration {
    public function up(): void {
        DB::unprepared(<<<'SQL'
-- DO $ and END $ are only a line comment
SELECT 'DO $ and END $ and $tag$ are only string content';
SELECT E'escaped quote \\' then still literal DO $';
SELECT schema$tag$column FROM some_table;
/* Nested comment start
   /* DO $ END $ nested comment */
   still a comment: AS $
*/
DO $$ BEGIN NULL; END $$;
SQL);
    }
};
"""


class DollarQuoteTests(unittest.TestCase):
    def test_valid_dollar_quote_has_no_problems(self):
        self.assertEqual(cm.check_dollar_quotes(GOOD), [])

    def test_collapsed_dollar_delimiters_are_detected(self):
        messages = [message for _line, message in cm.check_dollar_quotes(CORRUPT)]
        self.assertTrue(any("opens with a lone '$'" in message for message in messages))
        self.assertTrue(any("closes with a lone '$'" in message for message in messages))

    def test_line_numbers_point_to_problem(self):
        line = cm.check_dollar_quotes(CORRUPT)[0][0]
        self.assertEqual(CORRUPT.splitlines()[line - 1].strip(), "DO $")

    def test_custom_tag_with_inner_string_dollars_is_valid(self):
        self.assertEqual(cm.check_dollar_quotes(CUSTOM_TAG), [])

    def test_unterminated_custom_tag_is_detected(self):
        malformed = CUSTOM_TAG.replace("$func$ LANGUAGE", "LANGUAGE")
        self.assertTrue(any("unterminated" in message for _line, message in cm.check_dollar_quotes(malformed)))

    def test_comments_and_sql_literals_do_not_create_false_positives(self):
        self.assertEqual(cm.check_dollar_quotes(SQL_WITH_COMMENTS_AND_LITERALS), [])

    def test_php_variables_outside_sql_heredoc_are_ignored(self):
        source = "<?php\n$a = $b . '$c$';\nreturn new class extends Migration {};\n"
        self.assertEqual(cm.check_dollar_quotes(source), [])


class FileNameTests(unittest.TestCase):
    def test_unique_sequences_pass(self):
        self.assertEqual(cm.check_names([
            "2026_11_01_000001_create_a.php",
            "2026_11_02_000002_create_b.php",
        ]), ([], []))

    def test_invalid_file_names_fail(self):
        errors, _ = cm.check_names(["add_table.php", "2026_11_01_1_short_sequence.php"])
        self.assertEqual(len(errors), 2)

    def test_invalid_calendar_date_fails(self):
        errors, _ = cm.check_names(["2026_13_32_000001_bad_date.php"])
        self.assertEqual(len(errors), 1)
        self.assertIn("invalid calendar date", errors[0])

    def test_duplicate_sequences_fail_without_baseline(self):
        errors, _ = cm.check_names([
            "2026_11_25_000033_create_platform_operator_grant_lifecycle.php",
            "2026_11_26_000033_require_stored_statutory_source_document.php",
        ])
        self.assertEqual(len(errors), 1)
        self.assertIn("duplicate migration sequence 000033", errors[0])

    def test_sequence_gap_warns_by_default_and_fails_when_strict(self):
        names = ["2026_11_01_000001_a.php", "2026_11_02_000004_b.php"]
        errors, warnings = cm.check_names(names)
        self.assertEqual(errors, [])
        self.assertTrue(warnings)
        strict_errors, _ = cm.check_names(names, strict_gaps=True)
        self.assertEqual(len(strict_errors), 1)

    def test_sequence_out_of_date_order_warns(self):
        errors, warnings = cm.check_names([
            "2026_11_01_000002_a.php", "2026_11_02_000001_b.php"
        ])
        self.assertEqual(errors, [])
        self.assertTrue(any("runs after" in warning for warning in warnings))

    def test_duplicate_slug_with_different_sequences_fails(self):
        errors, _ = cm.check_names([
            "2026_11_01_000001_add_x.php", "2026_11_02_000002_add_x.php"
        ])
        self.assertEqual(len(errors), 1)
        self.assertIn("same migration name 'add_x'", errors[0])


class BaselineTests(unittest.TestCase):
    HISTORICAL = [
        "2026_11_22_000009_create_sample_room_and_fit_workflow_tables.php",
        "2026_11_22_000009_create_scoped_access_and_merchandising_delivery_controls.php",
    ]
    BASELINE = {"duplicate_sequences": {9: set(HISTORICAL)}, "complete_history_minimum_file_count": 10}

    def test_exact_historical_duplicate_is_accepted_with_warning(self):
        errors, warnings = cm.check_names(self.HISTORICAL, baseline=self.BASELINE, require_baseline=True)
        self.assertEqual(errors, [])
        self.assertTrue(any("known historical duplicate sequence 000009" in warning for warning in warnings))

    def test_missing_historical_file_is_an_error_for_complete_history(self):
        names = self.HISTORICAL[:1] + ["2026_11_23_%06d_other.php" % n for n in range(10, 20)]
        errors, _ = cm.check_names(names, baseline=self.BASELINE, require_baseline=True)
        self.assertTrue(any("historical duplicate baseline mismatch" in error for error in errors))

    def test_missing_entire_historical_sequence_is_an_error_for_complete_history(self):
        names = ["2026_11_23_%06d_other.php" % n for n in range(1, 12)]
        errors, _ = cm.check_names(names, baseline=self.BASELINE, require_baseline=True)
        self.assertTrue(any("historical duplicate baseline mismatch" in error for error in errors))

    def test_exact_baseline_is_not_required_for_legacy_main_snapshot(self):
        errors, _ = cm.check_names([
            "2026_11_27_000038_repair_quality_inspection_review_state.php"
        ], baseline=self.BASELINE)
        self.assertEqual(errors, [])

    def test_extra_file_on_historical_sequence_fails(self):
        names = self.HISTORICAL + ["2026_11_29_000009_something_new.php"]
        errors, _ = cm.check_names(names, baseline=self.BASELINE, require_baseline=True)
        self.assertTrue(any("historical duplicate baseline mismatch" in error for error in errors))
        self.assertTrue(any("duplicate migration sequence 000009" in error for error in errors))

    def test_main_promotion_collision_is_caught_by_sequence_and_name(self):
        errors, _ = cm.check_names([
            "2026_11_27_000038_repair_quality_inspection_review_state.php",
            "2026_11_29_000038_repair_quality_inspection_review_state.php",
        ], baseline=self.BASELINE, require_baseline=False)
        self.assertEqual(len(errors), 2)
        self.assertTrue(any("duplicate migration sequence 000038" in error for error in errors))
        self.assertTrue(any("same migration name 'repair_quality_inspection_review_state'" in error for error in errors))

    def test_shipped_baseline_is_loaded(self):
        baseline = cm.load_baseline(os.path.join(HERE, "..", "migration-sequence-baseline.json"))
        self.assertEqual(set(baseline["duplicate_sequences"]), {9})
        self.assertGreaterEqual(baseline["complete_history_minimum_file_count"], 10)


class DirectoryTests(unittest.TestCase):
    def make_directory(self, files):
        directory = tempfile.mkdtemp()
        for name, source in files.items():
            with open(os.path.join(directory, name), "w", encoding="utf-8") as handle:
                handle.write(source)
        return directory

    def test_valid_directory_passes(self):
        directory = self.make_directory({"2026_11_27_000001_valid.php": GOOD})
        self.assertEqual(cm.main([directory]), 0)

    def test_invalid_sql_directory_fails(self):
        directory = self.make_directory({
            "2026_11_27_000001_valid.php": GOOD,
            "2026_11_27_000002_bad.php": CORRUPT,
        })
        self.assertEqual(cm.main([directory]), 1)

    def test_main_style_single_migration_is_scanned_for_bad_sql(self):
        directory = self.make_directory({
            "2026_11_27_000038_repair_quality_inspection_review_state.php": CORRUPT,
        })
        self.assertEqual(cm.main([directory]), 1)

    def test_missing_directory_is_usage_error(self):
        self.assertEqual(cm.main(["/no/such/migrations-directory"]), 2)


if __name__ == "__main__":
    unittest.main()
