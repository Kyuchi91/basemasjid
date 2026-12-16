@php
    $statementData = [
        'title' => $title,
        'scope' => $scope,
        'period' => $date($from).' – '.$date($to),
        'from' => $date($from),
        'to' => $date($to),
        'opening' => $money($opening),
        'closing' => $money($closing),
        'totalReceived' => $money($entries->sum('received')),
        'totalPaid' => $money($entries->sum('paid')),
        'entries' => $entries->map(function ($entry) use ($date, $money) {
            $accounts = $entry->accounts->map(function ($account) use ($entry, $money) {
                $name = $account->account_code === \App\Domain\Books::CASH ? 'Tunai' : $account->account_name;
                if ($entry->accounts->count() > 1) {
                    $name .= $account->received ? ' +'.$money($account->received) : '';
                    $name .= $account->paid ? ' -'.$money($account->paid) : '';
                }

                return $name;
            });
            return [
                $date($entry->posted_on),
                array_values(array_filter([$entry->memo, $entry->party, $entry->categories,
                    $entry->payment_reference ? 'Ruj. '.$entry->payment_reference : null])),
                $accounts->when($entry->method !== '—' && ! $accounts->contains($entry->method),
                    fn ($list) => $list->push($entry->method))->all(),
                $entry->received ? $money($entry->received) : '',
                $entry->paid ? $money($entry->paid) : '',
                $money($entry->balance),
            ];
        })->all(),
    ];
@endphp
@include('statement-pdf-data', ['statementData' => $statementData])
