                    <div class="nf-card nf-compliance-card" data-dashboard-part="today-compliance">
                        <div class="nf-card-header nf-side-header">
                            <h2 class="nf-card-title">{{ __('Today\'s Compliance') }}</h2>
                            <a class="nf-side-link" href="{{ route('reports.index') }}">{{ __('View report') }}</a>
                        </div>
                        <div class="nf-compliance-list">
                            @foreach ($complianceRows as $row)
                                <div class="nf-compliance-row">
                                    <span class="nf-compliance-icon is-{{ $row['tone'] }}">
                                        <i class="{{ $row['icon'] }}" aria-hidden="true"></i>
                                    </span>
                                    <div class="nf-compliance-label">
                                        {{ $row['label'] }}
                                    </div>
                                    <span class="nf-compliance-status is-{{ $row['statusTone'] }}"
                                        @if ($row['label'] === 'Registers') data-dashboard-signed-in-meta @endif>{{ $row['status'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
