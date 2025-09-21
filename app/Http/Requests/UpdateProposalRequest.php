<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProposalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $proposal = $this->route('proposal');

        if ($user->isAdministrator()) {
            return true;
        }
    
        if ($user->isSpeaker() && $proposal->user_id === $user->id) {
            if ($this->has('status') && $this->status !== $proposal->status) {
                return false;
            }
            return true;
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:4096'],
        ];

        if ($this->user()->isAdministrator()) {
            $rules['status'] = ['required', 'in:pending,approved,rejected'];
        }

        return $rules;
    }

    public function messages()
    {
        return [
            'file.max' => 'The file may not be greater than 4MB.',
            'file.mimes' => 'The file must be a PDF.',
            'status.required' => 'The status field is required.',
            'status.in' => 'The selected status is invalid.',
        ];
    }
}
