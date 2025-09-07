<?php

namespace App\Http\Controllers;

use App\Models\AgreementTemplate;
use App\Models\RentalAgreement;
use App\Models\Tenant;
use App\Models\PmProperty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AgreementController extends Controller
{
    // Agreement Templates
    public function indexTemplates()
    {
        $templates = AgreementTemplate::all();
        return response()->json($templates);
    }

    public function storeTemplate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|in:lease,rental,maintenance,custom',
            'content' => 'required|string',
            'parameters' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $template = AgreementTemplate::create([
            'name' => $request->name,
            'type' => $request->type,
            'content' => $request->content,
            'parameters' => $request->parameters,
            'user_id' => Auth::id(),
            'created_by' => Auth::id(),
        ]);

        return response()->json($template, 201);
    }

    public function updateTemplate(Request $request, $id)
    {
        $template = AgreementTemplate::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|in:lease,rental,maintenance,custom',
            'content' => 'required|string',
            'parameters' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $template->update([
            'name' => $request->name,
            'type' => $request->type,
            'content' => $request->content,
            'parameters' => $request->parameters,
            'updated_by' => Auth::id(),
        ]);

        return response()->json($template);
    }

    public function destroyTemplate($id)
    {
        $template = AgreementTemplate::findOrFail($id);
        $template->update(['deleted_by' => Auth::id()]);
        $template->delete();

        return response()->json(['message' => 'Template deleted successfully']);
    }

    // Rental Agreements
    public function indexAgreements()
    {
        $agreements = RentalAgreement::with(['tenant', 'property'])->get();
        \Log::info($agreements->toArray());
        return response()->json($agreements);
    }

    // public function storeAgreement(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'template_id' => 'required|exists:pm_agreement_templates,id',
    //         'tenant_id' => 'required|exists:pm_tenants,id',
    //         'property_id' => 'required|exists:pm_properties,id',
    //         'parameters' => 'required|array',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['errors' => $validator->errors()], 422);
    //     }

    //     $template = AgreementTemplate::findOrFail($request->template_id);
    //     $tenant = Tenant::findOrFail($request->tenant_id);
    //     $property = PmProperty::findOrFail($request->property_id);

    //     // Generate content from template and parameters
    //     $content = $this->generateContent($template->content, $request->parameters);

    //     $agreement = RentalAgreement::create([
    //         'template_id' => $request->template_id,
    //         'template_name' => $template->name,
    //         'tenant_id' => $request->tenant_id,
    //         'property_id' => $request->property_id,
    //         'variables' => $request->parameters,
    //         'content' => $content,
    //         'status' => 'draft',
    //         'user_id' => Auth::id(),
    //         'created_by' => Auth::id(),
    //         'updated_by' => Auth::id(),
    //     ]);

    //     return response()->json($agreement, 201);
    // }
    public function storeAgreement(Request $request)
{
    $validator = Validator::make($request->all(), [
        'template_id' => 'required|exists:pm_agreement_templates,id',
        'tenant_id' => 'required|exists:pm_tenants,id',
        'property_id' => 'required|exists:pm_properties,id',
        'parameters' => 'required|array',
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    $template = AgreementTemplate::findOrFail($request->template_id);
    $tenant = Tenant::findOrFail($request->tenant_id);
    $property = PmProperty::findOrFail($request->property_id);

    $content = $this->generateContent($template->content, $request->parameters);

    $agreement = RentalAgreement::create([
        'template_id' => $request->template_id,
        'template_name' => $template->name,
        'tenant_id' => $request->tenant_id,
        'property_id' => $request->property_id,
        'variables' => $request->parameters,
        'content' => $content,
        'status' => 'draft',
        'user_id' => Auth::id(),
        'created_by' => Auth::id(),
        'updated_by' => Auth::id(),
    ]);

    // Eager-load the tenant and property relationships
    $agreement->load(['tenant', 'property']);

    return response()->json($agreement, 201);
}

    public function showAgreement($id)
    {
        $agreement = RentalAgreement::with(['tenant', 'property'])->findOrFail($id);
        return response()->json($agreement);
    }

    public function updateAgreement(Request $request, $id)
    {
        $agreement = RentalAgreement::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'parameters' => 'sometimes|array',
            'status' => 'sometimes|in:draft,finalized,signed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $updates = [];
        if ($request->has('parameters')) {
            $template = AgreementTemplate::findOrFail($agreement->template_id);
            $updates['variables'] = $request->parameters;
            $updates['content'] = $this->generateContent($template->content, $request->parameters);
        }
        if ($request->has('status')) {
            $updates['status'] = $request->status;
        }

        $updates['updated_by'] = Auth::id();
        $agreement->update($updates);

        return response()->json($agreement);
    }

    public function destroyAgreement($id)
    {
        $agreement = RentalAgreement::findOrFail($id);
        $agreement->update(['deleted_by' => Auth::id()]);
        $agreement->delete();

        return response()->json(['message' => 'Agreement deleted successfully']);
    }

    private function generateContent($templateContent, $parameters)
    {
        $content = $templateContent;
        foreach ($parameters as $key => $value) {
            $content = str_replace("{{{$key}}}", $value, $content);
        }
        return $content;
    }
}