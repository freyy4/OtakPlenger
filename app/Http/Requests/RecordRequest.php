<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Post;
use App\Services\ModuleRegistry;
use App\Services\WorkspaceContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $module = $this->route('module');
        $ctx = app(WorkspaceContext::class);
        $rules = [];
        foreach (ModuleRegistry::definition($module)['fields'] as $name => $field) {
            $r = [$field['required'] ? 'required' : 'nullable'];
            switch ($field['type']) {
                case 'branch': $r[] = 'integer';
                    $model = ModuleRegistry::model($module);
                    $currentBranch = $this->route('record') ? $model::visibleTo($this->user())->find($this->route('record'))?->branch_id : null;
                    $r[] = Rule::in(Branch::withTrashed()->visibleTo($this->user())->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('id', $currentBranch))->pluck('id')->all());
                    break;
                case 'post': $r[] = 'integer';
                    $r[] = Rule::in(Post::visibleTo($this->user())->where('branch_id', $this->branch_id)->where('platform', $this->platform)->pluck('id')->all());
                    break;
                case 'select': $r[] = Rule::in($field['options']);
                    break;
                case 'number': $r = array_merge($r, ['integer', 'min:0', 'max:1000000000000']);
                    break;
                case 'money': $r = array_merge($r, ['numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2']);
                    break;
                case 'date': $r[] = 'date_format:Y-m-d';
                    break;
                case 'datetime-local': $r[] = 'date_format:Y-m-d\TH:i';
                    break;
                case 'url': $r = array_merge($r, ['url:http,https', 'max:255']);
                    break;
                default: $r[] = 'string';
                    $r[] = $field['type'] === 'textarea' ? 'max:20000' : 'max:255';
            }
            $rules[$name] = $r;
        }
        if ($module === 'branches') {
            $rules['code'][] = Rule::unique('branches')->where('workspace_id', $ctx->id())->ignore($this->route('record'));
        }
        if (isset($rules['ends_at'])) {
            $rules['ends_at'][] = 'after:starts_at';
        }
        if ($module === 'posts') {
            $rules['asset'] = ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,mp4,mov', 'max:20480'];
            if (in_array($this->status, ['scheduled', 'posted', 'delayed'])) {
                $rules['scheduled_at'][0] = 'required';
            }
        }

        return $rules;
    }

    public function attributes(): array
    {
        return collect(ModuleRegistry::definition($this->route('module'))['fields'])->mapWithKeys(fn ($field, $key) => [$key => $field['label']])->all();
    }
}
