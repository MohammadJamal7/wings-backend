<?php

namespace App\Http\Requests;

use App\Models\Pigeon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class UpdatePigeonRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // User must be authenticated and own the pigeon or be an admin
        if (!Auth::check()) {
            return false;
        }

        $pigeon = $this->route('pigeon');
        
        $user = Auth::user();
        
        // If user is admin/club/federation, allow
        if ($user && in_array($user->role, ['club', 'federation', 'company'])) {
            return true;
        }

        // If user owns the pigeon, allow
        return $pigeon && $pigeon->owner_id === $user?->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $pigeon = $this->route('pigeon');
        
        return [
            'name' => 'sometimes|required|string|max:255',
            'ring_number' => [
                'sometimes',
                'required',
                'string',
                'max:100',
                Rule::unique('pigeons', 'ring_number')->ignore($pigeon?->id),
            ],
            'owner_id' => 'sometimes|exists:users,id',
            'club_id' => 'sometimes|nullable|exists:clubs,id',
            'gender' => ['sometimes', 'required', Rule::in(Pigeon::getGenders())],
            'status' => ['sometimes', Rule::in(Pigeon::getStatuses())],
            'breed' => ['sometimes', 'required', Rule::in(Pigeon::getBreeds())],
            'color' => 'sometimes|required|string|max:100',
            'birth_date' => 'sometimes|required|date|before:today',
            'father_id' => 'sometimes|nullable|exists:pigeons,id',
            'mother_id' => 'sometimes|nullable|exists:pigeons,id',
            'image' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'notes' => 'sometimes|nullable|string|max:1000',
            'metadata' => 'sometimes|nullable|array',
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'The pigeon name is required.',
            'ring_number.required' => 'The ring number is required.',
            'ring_number.unique' => 'This ring number is already taken.',
            'gender.required' => 'The pigeon gender is required.',
            'gender.in' => 'The selected gender is invalid.',
            'breed.required' => 'The pigeon breed is required.',
            'breed.in' => 'The selected breed is invalid.',
            'color.required' => 'The pigeon color is required.',
            'birth_date.required' => 'The birth date is required.',
            'birth_date.before' => 'The birth date must be before today.',
            'image.image' => 'The file must be an image.',
            'image.mimes' => 'The image must be a file of type: jpeg, png, jpg, gif.',
            'image.max' => 'The image size must not exceed 2MB.',
            'father_id.exists' => 'The selected father pigeon does not exist.',
            'mother_id.exists' => 'The selected mother pigeon does not exist.',
            'owner_id.exists' => 'The selected owner does not exist.',
            'club_id.exists' => 'The selected club does not exist.',
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  \Illuminate\Validation\Validator  $validator
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $pigeon = $this->route('pigeon');
            
            // Ensure father and mother are different
            if ($this->father_id && $this->mother_id && $this->father_id === $this->mother_id) {
                $validator->errors()->add('mother_id', 'Father and mother cannot be the same pigeon.');
            }

            // Ensure we're not setting the pigeon as its own parent
            if ($pigeon && ($this->father_id === $pigeon->id || $this->mother_id === $pigeon->id)) {
                $validator->errors()->add('father_id', 'A pigeon cannot be its own parent.');
            }

            // Ensure father is male and mother is female (if specified)
            if ($this->father_id) {
                $father = Pigeon::find($this->father_id);
                if ($father && $father->gender !== 'male') {
                    $validator->errors()->add('father_id', 'Father must be a male pigeon.');
                }
            }

            if ($this->mother_id) {
                $mother = Pigeon::find($this->mother_id);
                if ($mother && $mother->gender !== 'female') {
                    $validator->errors()->add('mother_id', 'Mother must be a female pigeon.');
                }
            }
        });
    }
}
