<?php

namespace Database\Seeders;

use App\Models\{LegalSource, TaxPeriod, DeductionType, LimitGroup, DeductionRule, RequiredDocument, DeductionTypeDocument, InformationArticle};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $data = json_decode(file_get_contents(database_path('data/rules.json')), true, flags: JSON_THROW_ON_ERROR);
            $sources = [];
            $types = [];
            $groups = [];
            $documents = [];
            foreach ($data['sources'] as $row) {
                $sources[$row['code']] = LegalSource::firstOrCreate(['code' => $row['code']], $row)->id;
            }
            foreach ($data['types'] as $row) {
                $types[$row['code']] = DeductionType::firstOrCreate(['code' => $row['code']], $row)->id;
            }
            foreach ($data['periods'] as $row) {
                $brackets = $row['brackets'];
                $row['legal_source_id'] = $sources[$row['source']];
                unset($row['source'], $row['brackets']);
                $period = TaxPeriod::firstOrCreate(['year' => $row['year']], $row);
                if ($period->wasRecentlyCreated) {
                    foreach ($brackets as $bracket) {
                        $period->brackets()->create($bracket);
                    }
                }
            }
            foreach ($data['limits'] as $row) {
                $row['legal_source_id'] = $sources[$row['source']];
                unset($row['source']);
                $groups[$row['code'].'_'.$row['start_year']] = LimitGroup::firstOrCreate(['code' => $row['code'], 'start_year' => $row['start_year']], $row)->id;
            }
            foreach ($data['rules'] as $row) {
                $row['deduction_type_id'] = $types[$row['deduction_type']];
                $row['limit_group_id'] = $groups[$row['limit_group'].'_'.$row['start_year']];
                $row['legal_source_id'] = $sources[$row['source']];
                unset($row['source'], $row['deduction_type'], $row['limit_group']);
                DeductionRule::firstOrCreate(['code' => $row['code']], $row);
            }
            foreach ($data['documents'] as $row) {
                $row['legal_source_id'] = $sources[$row['source']];
                unset($row['source']);
                $documents[$row['code']] = RequiredDocument::firstOrCreate(['code' => $row['code']], $row)->id;
            }
            foreach ($data['mappings'] as $row) {
                $row['deduction_type_id'] = $types[$row['deduction_type']];
                $row['required_document_id'] = $documents[$row['document']];
                unset($row['deduction_type'], $row['document']);
                DeductionTypeDocument::firstOrCreate(['deduction_type_id' => $row['deduction_type_id'], 'required_document_id' => $row['required_document_id'], 'start_year' => $row['start_year']], $row);
            }
            foreach ($data['articles'] as $row) {
                $row['legal_source_id'] = $sources[$row['source']];
                unset($row['source']);
                InformationArticle::firstOrCreate(['slug' => $row['slug']], $row);
            }
        });
    }
}
