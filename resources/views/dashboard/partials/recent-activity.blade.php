                    <section class="nf-card nf-feed-card nf-recent-activity-card" data-dashboard-part="recent-activity">
                        <div class="nf-card-header">
                            <div>
                            <h2 class="nf-card-title">{{ __('Recent Activity') }}</h2>
                                <div class="nf-card-subtitle">Live updates for {{ $selectedRoomName }}</div>
                            </div>
                            <span class="nf-badge">{{ $feedItemCount }} updates</span>
                        </div>
                        <div class="home-feed" data-home-feed>
                            @include('partials.home_feed', ['feedItems' => $feedItems])
                        </div>
                    </section>
