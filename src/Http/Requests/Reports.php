<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Inovector\Mixpost\Models\Account;
use Inovector\Mixpost\Reports\AccountReports;

class Reports extends FormRequest
{
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', 'exists:mixpost_accounts,id'],
            'period' => ['required', 'string', Rule::in(['7_days', '30_days', '90_days'])],
        ];
    }

    public function handle(): array
    {
        $account = Account::find($this->get('account_id'));

        return (new AccountReports)($account, $this->get('period', ''));
    }
}
