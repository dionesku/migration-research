<?php namespace Nextico\Resoma\Updates;

use October\Rain\Database\Updates\Seeder;
use Nextico\Resoma\Models\Publication;
use System\Models\File;

class Seeder1015 extends Seeder
{
    public $mappings = [
        "Discussion Brief - Cities as direct service-providers" => "Cities - Discussion Brief.pdf", 
        "National Stakeholder Report - Cities as direct service-providers" => "Cities - National Stakeholder Report.pdf", 
        "Policy Options Brief - Cities as direct service-providers" => "Cities - Policy Options Brief.pdf", 
        "Discussion Brief - Migration-related conditionality in EU external funding" => "Conditionality - Discussion Brief.pdf", 
        "National Stakeholder Report - Migration-related conditionality in EU external funding" => "Conditionality - National Stakeholder Report.pdf", 
        "Policy Options Brief - Migration-related conditionality in EU external funding" => "Conditionality - Policy Options Brief.pdf", 
        "Discussion Brief - Crackdown on NGOs assisting refugees and other migrants" => "Crackdown - Discussion Brief.pdf", 
        "Final Synthetic Report - Crackdown on NGOs assisting refugees and other migrants" => "Crackdown - Final Synthetic Report.pdf", 
        "National Stakeholder Report - Crackdown on NGOs assisting refugees and other migrants" => "Crackdown - National Stakeholder Report.pdf", 
        "Policy Options Brief - Crackdown on NGOs assisting refugees and other migrants" => "Crackdown - Policy Options Brief.pdf", 
        "Discussion Brief - Hardship of family reunion for beneficiaries of international protection" => "Family Reunion - Discussion Brief.pdf", 
        "National Stakeholder Report - Hardship of family reunion for beneficiaries of international protection" => "Family Reunion - National Stakeholder Report.pdf", 
        "Policy Options Brief - Hardship of family reunion for beneficiaries of international protection" => "Family Reunion - Policy Options Brief.pdf", 
        "National Stakeholder Report - Sustaining the mainstreaming of integration" => "Mainstraming - National Stakeholder Report.pdf", 
        "Discussion Brief - Sustaining the mainstreaming of integration" => "Mainstreaming - Discussion Brief.pdf", 
        "Policy Options Brief - Sustaining the mainstreaming of integration" => "Mainstreaming - Policy Options Brief .pdf", 
        "Final Synthetic Report - Sustaining the mainstreaming of integration" => "Mainstreaming & Cities - Final Synthetic Report.pdf", 
        "Discussion Brief - Responsibility-sharing for asylum decision-making" => "Responsibility Sharing - Discussion Brief.pdf", 
        "National Stakeholder Report - Responsibility-sharing for asylum decision-making" => "Responsibility Sharing - National Stakeholder Report.pdf", 
        "Final Synthetic Report - Responsibility-sharing for asylum decision-making" => "Responsibility Sharing & Safe Third Country - Final Synthetic Report.pdf", 
        "Discussion Brief - EU return policy" => "Return - Discussion Brief.pdf", 
        "National Stakeholder Report - EU return policy" => "Return - National Stakeholder Report.pdf", 
        "Policy Options Brief - EU return policy" => "Return - Policy Options Brief.pdf", 
        "Discussion Brief - The role and limits of the Safe third country concept in EU Asylum policy" => "Safe Third Country - Discussion Brief.pdf", 
        "National Stakeholder Report - The role and limits of the Safe third country concept in EU Asylum policy" => "Safe Third Country - National Stakeholder Report.pdf", 
        "Policy Options Brief - The role and limits of the Safe third country concept in EU Asylum policy" => "Safe Third Country - Policy Options Brief.pdf", 
        "Discussion Brief - The social inclusion of undocumented migrants" => "Undocumented - Discussion Brief.pdf", 
        "National Stakeholder Report - The social inclusion of undocumented migrants" => "Undocumented - National Stakeholder Report.pdf", 
        "Policy Options Brief - The social inclusion of undocumented migrants" => "Undocumented - Policy Options Brief.pdf", 
        "Ask the Expert 1 - Funding a long-term comprehensive approach to integration at the local level" => "Comprehensive Integration - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Funding a long-term comprehensive approach to integration at the local level" => "Comprehensive Integration - Ask the Expert 2.pdf", 
        "Discussion Brief - Funding a long-term comprehensive approach to integration at the local level" => "Comprehensive Integration - Discussion Brief.pdf", 
        "National Stakeholder Report - Funding a long-term comprehensive approach to integration at the local level" => "Comprehensive Integration - National Stakeholder Report.pdf", 
        "Policy Option Brief - Funding a long-term comprehensive approach to integration at the local level" => "Comprehensive Integration - Policy Option Brief.pdf", 
        "Policy Option Brief - The increasing use of detention of asylum seekers and irregular migrants in the EU" => "Dention - Policy Option Brief.pdf", 
        "Ask the Expert 1 - The increasing use of detention of asylum seekers and irregular migrants in the EU" => "Detention - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - The increasing use of detention of asylum seekers and irregular migrants in the EU" => "Detention - Ask the Expert 2.pdf", 
        "Discussion Brief - The increasing use of detention of asylum seekers and irregular migrants in the EU" => "Detention - Discussion Brief.pdf", 
        "National Stakeholder Report - The increasing use of detention of asylum seekers and irregular migrants in the EU" => "Detention - National Stakeholder Report.pdf", 
        "Ask the Expert 1 - Implementation of the Global Compacts on Migration (GCM)" => "GCM - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Implementation of the Global Compacts on Migration (GCM)" => "GCM - Ask the Expert 2.pdf", 
        "Discussion Brief - Implementation of the Global Compacts on Migration (GCM)" => "GCM - Discussion Brief.pdf", 
        "National Stakeholder Report - Implementation of the Global Compacts on Migration (GCM)" => "GCM - National Stakeholder Report.pdf", 
        "Policy Option Brief - Implementation of the Global Compacts on Migration (GCM)" => "GCM - Policy Option Brief.pdf", 
        "Ask the Expert 1 - Implementation of the Global Compacts on Refugees (GCR)" => "GCR - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Implementation of the Global Compacts on Refugees (GCR)" => "GCR - Ask the Expert 2.pdf", 
        "Discussion Brief - Implementation of the Global Compacts on Refugees (GCR)" => "GCR - Discussion Brief.pdf", 
        "National Stakeholder Report - Implementation of the Global Compacts on Refugees (GCR)" => "GCR - National Stakeholder Report.pdf", 
        "Policy Option Brief - Implementation of the Global Compacts on Refugees (GCR)" => "GCR - Policy Option Brief.pdf", 
        "Ask the Expert 1 - Public opinion on migrants: the effect of information and disinformation about EU policies" => "Public Opinion - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Public opinion on migrants: the effect of information and disinformation about EU policies" => "Public Opinion - Ask the Expert 2.pdf", 
        "Discussion Brief - Public opinion on migrants: the effect of information and disinformation about EU policies" => "Public Opinion - Discussion Brief.pdf", 
        "Final Synthetic Report - Public opinion on migrants: the effect of information and disinformation about EU policies" => "Public Opinion - Final Synthetic Report.pdf", 
        "National Stakeholder Report - Public opinion on migrants: the effect of information and disinformation about EU policies" => "Public Opinion - National Stakeholder Report.pdf", 
        "Policy Option Brief - Public opinion on migrants: the effect of information and disinformation about EU policies" => "Public Opinion - Policy Option Brief.pdf", 
        "ReSOMA Task Force Report 2018 -" => "ReSOMA Task Force Report 2018.pdf", 
        "ReSOMA Task Force Report 2019 -" => "ReSOMA Task Force Report 2019.pdf", 
        "Ask the Expert 1 - Search and rescue operations and Dublin: ad hoc responses to refusals to disembarkation" => "SAR & Dublin - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Search and rescue operations and Dublin: ad hoc responses to refusals to disembarkation" => "SAR & Dublin - Ask the Expert 2.pdf", 
        "Discussion Brief - Search and rescue operations and Dublin: ad hoc responses to refusals to disembarkation" => "SAR & Dublin - Discussion Brief.pdf", 
        "Final Synthetic Report - Search and rescue operations and Dublin: ad hoc responses to refusals to disembarkation" => "SAR & Dublin - Final Synthetic Report.pdf", 
        "National Stakeholder Report - Search and rescue operations and Dublin: ad hoc responses to refusals to disembarkation" => "SAR & Dublin - National Stakeholder Report.pdf", 
        "Policy Option Brief - Search and rescue operations and Dublin: ad hoc responses to refusals to disembarkation" => "SAR & Dublin - Policy Option Brief.pdf", 
        "Ask the Expert 1 - Secondary movements of asylum seekers within the European Union" => "Secondary Movements - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Secondary movements of asylum seekers within the European Union" => "Secondary Movements - Ask the Expert 2.pdf", 
        "Discussion Brief - Secondary movements of asylum seekers within the European Union" => "Secondary Movements - Discussion Brief.pdf", 
        "National Stakeholder Report - Secondary movements of asylum seekers within the European Union" => "Secondary Movements - National Stakeholder Report.pdf", 
        "Policy Option Brief - Secondary movements of asylum seekers within the European Union" => "Secondary Movements - Policy Option Brief.pdf", 
        "Ask the Expert 1 - Integration outcomes of recent sponsorship and humanitarian visa arrivals" => "Sponsorship & Humanitarian Visa - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Integration outcomes of recent sponsorship and humanitarian visa arrivals" => "Sponsorship & Humanitarian Visa - Ask the Expert 2.pdf", 
        "Discussion Brief - Integration outcomes of recent sponsorship and humanitarian visa arrivals" => "Sponsorship & Humanitarian Visa - Discussion Brief.pdf", 
        "National Stakeholder Report - Integration outcomes of recent sponsorship and humanitarian visa arrivals" => "Sponsorship & Humanitarian Visa - National Stakeholder Report.pdf", 
        "Policy Option Brief - Integration outcomes of recent sponsorship and humanitarian visa arrivals" => "Sponsorship & Humanitarian Visa - Policy Option Brief.pdf", 
        "Ask the Expert 1 - Strategic litigation of criminalisation cases" => "Strategic Litigation - Ask the Expert 1.pdf", 
        "Ask the Expert 2 - Strategic litigation of criminalisation cases" => "Strategic Litigation - Ask the Expert 2.pdf", 
        "Discussion Brief - Strategic litigation of criminalisation cases" => "Strategic Litigation - Discussion Brief.pdf", 
        "Final Synthetic Report - Strategic litigation of criminalisation cases" => "Strategic Litigation - Final Synthetic Report.pdf", 
        "National Stakeholder Report - Strategic litigation of criminalisation cases" => "Strategic Litigation - National Stakeholder Report.pdf", 
        "Policy Option Brief - Strategic litigation of criminalisation cases" => "Strategic Litigation - Policy Option Brief.pdf", 
    ];

    public function run()
    {
        $publications = Publication::all();

        foreach ($publications as $publication) {

            $fileName = array_get($this->mappings, $publication->title);
    
            if($fileName) {
                $file = new File;
                $file->data = base_path('plugins/nextico/resoma/assets/pdf/publications/' . $fileName);
                $publication->attachment()->add($file);
            }
        }
        

        
    }

}