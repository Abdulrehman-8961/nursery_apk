<div class="modal fade teething-modal" id="teethingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('Teething') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('teethings.store') }}" enctype="multipart/form-data"
                    data-teething-form>
                    @csrf
                    <input type="hidden" name="_method" value="POST" data-teething-method>
                    <input type="hidden" name="room_id" value="{{ $roomSelection }}">
                    <input type="hidden" name="teething_tooth_key" data-teething-tooth-key>
                    <input type="hidden" name="teething_tooth_label" data-teething-tooth-label>
                    <div class="modal-body">
                        <div class="message-children" data-teething-children>
                            @forelse ($children as $child)
                                @php
                                    $childInitial = $child->initials;
                                    $childPhoto = $child->photoUrl();
                                @endphp
                                <label class="message-child">
                                    <input type="checkbox" name="teething_children[]" value="{{ $child->id }}">
                                    <span class="message-child-avatar">
                                        @if ($childPhoto)
                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                        @else
                                            {{ $childInitial }}
                                        @endif
                                    </span>
                                    <span class="message-child-name">{{ $child->name }}</span>
                                </label>
                            @empty
                                <div class="text-muted small">{{ __('No children available.') }}</div>
                            @endforelse
                        </div>

                        <hr class="teething-divider">

                        <div data-teething-map-panel>
                            <div class="teething-map" data-teething-map>
                                <div id="mapContainer"><svg id="Layer_1" x="0px" y="0px"
                                        viewBox="0 0 336.30716 378.78442" xml:space="preserve" version="1.1"
                                        xmlns="http://www.w3.org/2000/svg" xmlns:svg="http://www.w3.org/2000/svg">
                                        <style type="text/css">
                                            .teeth .central_incisor {
                                                fill: #F8BBD0;
                                            }

                                            .teeth .lateral_incisor {
                                                fill: #DCEDC8;
                                            }

                                            .teeth .canine {
                                                fill: #FFE0B2;
                                            }

                                            .teeth .first_molar {
                                                fill: #E1BEE7;
                                            }

                                            .teeth .second_molar {
                                                fill: #B2EBF2;
                                            }

                                            .teeth.lost .central_incisor {
                                                fill: #EC407A;
                                            }

                                            .teeth.lost .lateral_incisor {
                                                fill: #9CCC65;
                                            }

                                            .teeth.lost .canine {
                                                fill: #FFA726;
                                            }

                                            .teeth.lost .first_molar {
                                                fill: #AB47BC;
                                            }

                                            .teeth.lost .second_molar {
                                                fill: #26C6DA;
                                            }

                                            .teeth.erupted .central_incisor {
                                                fill: #EC407A;
                                            }

                                            .teeth.erupted .lateral_incisor {
                                                fill: #9CCC65;
                                            }

                                            .teeth.erupted .canine {
                                                fill: #FFA726;
                                            }

                                            .teeth.erupted .first_molar {
                                                fill: #AB47BC;
                                            }

                                            .teeth.erupted .second_molar {
                                                fill: #26C6DA;
                                            }

                                            .teeth .central_incisor_background {
                                                fill: #FFFFFF;
                                            }

                                            .teeth .lateral_incisor_background {
                                                fill: #FFFFFF;
                                            }

                                            .teeth .canine_background {
                                                fill: #FFFFFF;
                                            }

                                            .teeth .first_molar_background {
                                                fill: #FFFFFF;
                                            }

                                            .teeth .second_molar_background {
                                                fill: #FFFFFF;
                                            }

                                            .teeth.erupted .central_incisor_background {
                                                fill: #EC407A;
                                            }

                                            .teeth.erupted .lateral_incisor_background {
                                                fill: #9CCC65;
                                            }

                                            .teeth.erupted .canine_background {
                                                fill: #FFA726;
                                            }

                                            .teeth.erupted .first_molar_background {
                                                fill: #AB47BC;
                                            }

                                            .teeth.erupted .second_molar_background {
                                                fill: #26C6DA;
                                            }

                                            .teeth.lost .central_incisor_background {
                                                fill: #FCE4EC;
                                            }

                                            .teeth.lost .lateral_incisor_background {
                                                fill: #F1F8E9;
                                            }

                                            .teeth.lost .canine_background {
                                                fill: #FFF3E0;
                                            }

                                            .teeth.lost .first_molar_background {
                                                fill: #F3E5F5;
                                            }

                                            .teeth.lost .second_molar_background {
                                                fill: #E0F7FA;
                                            }
                                        </style>
                                        <g transform="matrix(1,0,0,0.67976804,-117.70812,-15.644375)">
                                            <g id="upper_right_second_molar" class="teeth"
                                                transform="translate(-14.805195,14.025975)">
                                                <path class="second_molar_background"
                                                    d="m 178.9,203 -16.3,-1 c -13.8,-0.9 -25.8,11.8 -26.9,28.4 l -0.8,12.9 c -1.1,16.8 9.3,31.1 23.3,32 l 10.6,0.7 c 11.4,0.7 21.3,-9.8 22.2,-23.4 l 1.9,-30.2 c 0.7,-10.3 -5.6,-18.9 -14,-19.4 z">
                                                </path>
                                                <path class="second_molar"
                                                    d="m 179,200.7 -16.3,-1 c -15.1,-1 -28.2,12.8 -29.3,30.6 l -0.8,12.9 c -1.2,18 10.2,33.5 25.4,34.5 l 10.6,0.7 c 0.4,0 0.8,0 1.3,0 12.2,0 22.4,-11.3 23.4,-25.6 l 1.9,-30.2 C 196,211 188.7,201.3 179,200.7 Z m 11.6,21.4 -1.9,30.2 c -0.8,12.4 -9.6,22 -19.7,21.3 l -10.6,-0.7 c -12.6,-0.8 -22.1,-14.1 -21.1,-29.5 l 0.8,-12.9 c 1,-14.8 11.2,-26.3 23.2,-26.3 0.4,0 0.8,0 1.2,0 l 16.3,1.1 c 7.1,0.4 12.4,8 11.8,16.8 z">
                                                </path>
                                            </g>
                                            <g id="upper_right_first_molar" class="teeth"
                                                transform="translate(-14.805195,6.233767)">
                                                <path class="first_molar_background"
                                                    d="m 190.3,137.5 c -14.2,-3.3 -29,7.9 -33,24.9 -4,17 -0.3,31.5 13.9,34.9 14.2,3.3 29,-7.7 32.9,-24.7 4,-17 0.4,-31.7 -13.8,-35.1 z">
                                                </path>
                                                <path class="first_molar"
                                                    d="m 190.8,135.3 c -1.8,-0.4 -3.7,-0.6 -5.6,-0.6 -13.8,0 -26.5,11.5 -30.2,27.3 -2.2,9.2 -2.1,17.4 0.2,23.8 2.6,7.3 7.9,12 15.4,13.8 1.8,0.4 3.7,0.7 5.6,0.7 13.7,0 26.4,-11.4 30.1,-27.1 2.2,-9.2 2.1,-17.5 -0.1,-23.9 -2.6,-7.5 -7.9,-12.3 -15.4,-14 z m 11,36.8 c -3.2,13.6 -13.9,23.5 -25.6,23.5 -1.5,0 -3.1,-0.2 -4.6,-0.5 -6,-1.4 -10.1,-5 -12.1,-10.8 -2,-5.6 -2,-12.9 0,-21.3 3.2,-13.7 14,-23.7 25.7,-23.7 1.5,0 3,0.2 4.5,0.5 6,1.4 10,5.1 12.1,10.9 2,5.6 2,13 0,21.4 z">
                                                </path>
                                            </g>
                                            <g id="upper_right_canine" class="teeth"
                                                transform="translate(-14.805195,-1.558441)">
                                                <path class="canine_background"
                                                    d="m 192.5,103.7 c -4,3.5 -3.9,19.8 5.7,30.7 17.2,19.6 41.3,-6.5 24.6,-22.3 -11.2,-10.5 -26.3,-11.9 -30.3,-8.4 z">
                                                </path>
                                                <path class="canine"
                                                    d="m 199.1,99.7 c -2.5,0 -5.9,0.4 -8.1,2.3 -2.3,2 -3,5.8 -3.2,8.6 -0.5,6.6 1.5,17.3 8.7,25.4 5.6,6.4 11.5,7.8 15.4,7.8 7.5,0 14.6,-5 17.6,-12.5 2.9,-7.3 1,-15.1 -5,-20.8 -8.6,-8 -18.7,-10.8 -25.4,-10.8 z m 26,29.9 c -2.2,5.6 -7.7,9.5 -13.3,9.5 -4.2,0 -8.3,-2.1 -11.9,-6.2 -6.2,-7.1 -8,-16.3 -7.6,-22 0.2,-3 1,-4.9 1.6,-5.4 0.6,-0.6 2.3,-1.1 5.1,-1.1 5.5,0 14.6,2.5 22.1,9.5 4.8,4.4 6.2,10.1 4,15.7 z">
                                                </path>
                                            </g>
                                            <g id="upper_right_lateral_incisor" class="teeth"
                                                transform="translate(-11.688312,-11.688311)">
                                                <path class="lateral_incisor_background"
                                                    d="m 212.8,96.6 c 2.3,5.6 23,19.5 29.5,19.5 8.6,-0.1 12.6,-34 8.1,-40.8 -9.9,-16 -46.2,-0.3 -37.6,21.3 z">
                                                </path>
                                                <path class="lateral_incisor"
                                                    d="m 237.2,66.4 c -9.4,0 -19.4,5.2 -24.4,12.6 -3.9,5.7 -4.6,12.1 -2,18.4 2.7,6.6 24.2,20.9 31.6,20.9 0,0 0.1,0 0.1,0 2.7,0 5,-1.9 7,-5.5 5.3,-9.9 7.1,-32.7 3.1,-38.8 -3.2,-4.8 -8.6,-7.6 -15.4,-7.6 z m 8.1,44.3 c -1,1.9 -2.1,3.1 -2.9,3.1 v 2.3 -2.3 c -5.5,0 -25.4,-13.1 -27.4,-18 -2.5,-6.1 -0.5,-11.1 1.6,-14.1 4.2,-6.1 12.8,-10.6 20.6,-10.6 3,0 8.4,0.7 11.4,5.5 2.9,4.4 1.4,25.2 -3.3,34.1 z">
                                                </path>
                                            </g>
                                            <g id="upper_right_central_incisor" class="teeth"
                                                transform="translate(-10.909091,-34.285715)">
                                                <path class="central_incisor_background"
                                                    d="m 256.2,77.6 c 0.3,5.4 14.2,23.1 19.8,24.9 7.4,2.3 20.6,-25.5 18.8,-32.4 -4,-16.5 -39.8,-13.3 -38.6,7.5 z">
                                                </path>
                                                <path class="central_incisor"
                                                    d="m 277.6,57.3 c -7.5,0 -14.6,2.7 -18.9,7.4 -3.4,3.6 -5,8.1 -4.7,13.1 0.4,6.5 15,24.9 21.4,27 0.5,0.2 1.1,0.2 1.6,0.2 2.9,0 5.8,-2.1 9.1,-6.4 6.3,-8.2 12.5,-23.2 11,-29.1 -1.8,-7.4 -9.5,-12.2 -19.5,-12.2 z m 4.8,38.5 c -2.8,3.7 -4.9,4.8 -5.7,4.5 -4.5,-1.4 -18,-18.3 -18.2,-22.8 -0.2,-3.8 0.9,-7.1 3.5,-9.7 3.4,-3.6 9.4,-5.9 15.6,-5.9 5.9,0 13.4,2.3 15,8.8 1,3.6 -4.1,17.2 -10.2,25.1 z">
                                                </path>
                                            </g>
                                            <g id="upper_left_second_molar" class="teeth"
                                                transform="translate(-8.5714288,14.025975)">
                                                <path class="second_molar_background"
                                                    d="M 459.4,230.3 C 458.3,213.7 446.3,201 432.5,201.9 l -16.3,1 c -8.4,0.5 -14.7,9.2 -14,19.3 l 1.9,30.2 c 0.9,13.7 10.8,24.2 22.2,23.4 l 10.6,-0.7 c 13.9,-0.9 24.3,-15.2 23.3,-32 z">
                                                </path>
                                                <path class="second_molar"
                                                    d="m 461.7,230.2 c -1.1,-17.8 -14.2,-31.6 -29.3,-30.6 l -16.3,1 c -9.7,0.6 -16.9,10.4 -16.2,21.8 l 1.9,30.2 c 0.9,14.4 11.2,25.6 23.4,25.6 0.4,0 0.8,0 1.3,0 l 10.6,-0.7 c 15.2,-1 26.6,-16.4 25.4,-34.5 z m -24.9,42.7 -10.6,0.7 c -0.3,0 -0.6,0 -1,0 -9.7,0 -18,-9.4 -18.7,-21.3 l -1.9,-30.2 c -0.6,-8.8 4.8,-16.4 11.9,-16.8 l 16.3,-1.1 c 0.4,0 0.8,0 1.2,0 12.1,0 22.3,11.6 23.2,26.3 l 0.8,12.9 c 0.9,15.4 -8.5,28.7 -21.2,29.5 z">
                                                </path>
                                            </g>
                                            <g id="upper_left_first_molar" class="teeth"
                                                transform="translate(-8.5714288,6.233767)">
                                                <path class="first_molar_background"
                                                    d="m 404.9,137.5 c -14.2,3.3 -17.8,18.1 -13.8,35.1 4,17 18.7,28 32.9,24.7 14.2,-3.3 17.8,-17.9 13.9,-34.9 -4,-16.9 -18.8,-28.2 -33,-24.9 z">
                                                </path>
                                                <path class="first_molar"
                                                    d="m 409.9,134.6 c -1.9,0 -3.8,0.2 -5.6,0.6 -7.5,1.8 -12.8,6.6 -15.4,13.9 -2.2,6.5 -2.3,14.7 -0.1,23.9 3.7,15.7 16.3,27.1 30.1,27.1 1.9,0 3.8,-0.2 5.6,-0.7 7.5,-1.8 12.8,-6.5 15.4,-13.8 2.3,-6.4 2.3,-14.7 0.2,-23.8 -3.7,-15.7 -16.4,-27.2 -30.2,-27.2 z m 25.7,49.6 c -2.1,5.8 -6.1,9.4 -12.1,10.8 -1.5,0.4 -3,0.5 -4.6,0.5 -11.6,0 -22.4,-9.9 -25.6,-23.5 -2,-8.3 -2,-15.7 0,-21.4 2,-5.9 6.1,-9.5 12.1,-10.9 1.5,-0.3 3,-0.5 4.5,-0.5 11.7,0 22.5,10 25.7,23.7 2,8.4 2,15.7 0,21.3 z">
                                                </path>
                                            </g>
                                            <g id="upper_left_canine" class="teeth"
                                                transform="translate(-8.5714288,-1.558441)">
                                                <path class="canine_background"
                                                    d="m 402.7,103.7 c -4,-3.5 -19.1,-2.1 -30.3,8.5 -16.7,15.8 7.4,41.9 24.6,22.3 9.6,-11 9.7,-27.3 5.7,-30.8 z">
                                                </path>
                                                <path class="canine"
                                                    d="m 404.2,102 c -2.2,-1.9 -5.6,-2.3 -8.1,-2.3 -6.7,0 -16.8,2.8 -25.3,10.8 -6.1,5.7 -7.9,13.5 -5,20.8 3,7.4 10,12.5 17.6,12.5 3.9,0 9.7,-1.3 15.4,-7.8 7.1,-8.1 9.1,-18.8 8.7,-25.4 -0.3,-2.9 -1,-6.6 -3.3,-8.6 z m -9,30.9 c -3.6,4.1 -7.7,6.2 -11.9,6.2 -5.6,0 -11,-3.9 -13.3,-9.5 -2.2,-5.6 -0.8,-11.3 3.9,-15.8 7.5,-7 16.6,-9.5 22.1,-9.5 2.8,0 4.4,0.6 5.1,1.1 0.7,0.6 1.4,2.5 1.6,5.4 0.5,5.8 -1.3,15 -7.5,22.1 z">
                                                </path>
                                            </g>
                                            <g id="upper_left_lateral_incisor" class="teeth"
                                                transform="translate(-5.4545456,-11.688311)">
                                                <path class="lateral_incisor_background"
                                                    d="m 344.6,75.3 c -4.4,6.7 -0.4,40.7 8.1,40.8 6.5,0.1 27.3,-13.8 29.5,-19.5 C 391,75 354.7,59.3 344.6,75.3 Z">
                                                </path>
                                                <path class="lateral_incisor"
                                                    d="m 358,66.4 c -6.8,0 -12.2,2.7 -15.3,7.6 -4,6.1 -2.2,28.9 3.1,38.8 1.9,3.6 4.3,5.5 7,5.5 0,0 0.1,0 0.1,0 7.4,0 29,-14.3 31.6,-20.9 C 387,91 386.3,84.7 382.5,79 377.4,71.6 367.4,66.4 358,66.4 Z m 22.2,29.3 c -1.9,4.9 -21.9,18 -27.4,18 v 2.3 -2.3 c -0.8,0 -1.9,-1.2 -2.9,-3.1 -4.7,-8.9 -6.2,-29.7 -3.3,-34.2 3,-4.8 8.4,-5.5 11.4,-5.5 7.8,0 16.5,4.4 20.6,10.6 2.1,3.2 4,8.1 1.6,14.2 z">
                                                </path>
                                            </g>
                                            <g id="upper_left_central_incisor" class="teeth"
                                                transform="translate(-4.6753248,-34.285715)">
                                                <path class="central_incisor_background"
                                                    d="m 300.3,70.1 c -1.9,7 11.3,34.8 18.8,32.4 5.6,-1.8 19.5,-19.4 19.8,-24.9 1.2,-20.8 -34.6,-24 -38.6,-7.5 z">
                                                </path>
                                                <path class="central_incisor"
                                                    d="m 317.6,57.3 c -10,0 -17.7,4.8 -19.5,12.2 -1.6,5.9 4.7,21 11,29.1 3.3,4.3 6.3,6.4 9.1,6.4 0,0 0,0 0,0 0.6,0 1.1,-0.1 1.6,-0.2 6.4,-2 21.1,-20.4 21.4,-27 0.3,-5 -1.3,-9.6 -4.7,-13.1 -4.3,-4.7 -11.4,-7.4 -18.9,-7.4 z m 19,20.2 c -0.3,4.6 -13.7,21.4 -18.2,22.8 -0.1,0 -0.1,0 -0.2,0 -0.9,0 -2.9,-1.2 -5.5,-4.6 -6,-7.9 -11.1,-21.5 -10.1,-25.1 1.6,-6.5 9.1,-8.7 15,-8.7 6.2,0 12.1,2.3 15.6,5.9 2.5,2.7 3.6,5.9 3.4,9.7 z">
                                                </path>
                                            </g>
                                            <g id="lower_left_second_molar" class="teeth"
                                                transform="translate(-8.5714288,-2.3376626)">
                                                <path class="second_molar_background"
                                                    d="m 436.3,340.8 -10.6,-0.6 c -11.3,-0.7 -21.2,8.9 -22.1,21.5 l -1.9,27.6 c -0.7,9.3 5.6,17.2 14,17.7 l 16.2,1 c 13.7,0.8 25.7,-10.8 26.8,-26 l 0.8,-11.8 c 1.1,-15.5 -9.3,-28.6 -23.2,-29.4 z">
                                                </path>
                                                <path class="second_molar"
                                                    d="m 436.5,338.5 -10.6,-0.6 c -12.6,-0.7 -23.5,9.9 -24.5,23.6 l -1.9,27.6 c -0.4,5.3 1.3,10.6 4.7,14.4 3,3.4 7.1,5.4 11.4,5.7 l 16.2,1 c 0.5,0 1,0 1.5,0 14.4,0 26.6,-12.4 27.7,-28.2 l 0.8,-11.8 c 0.6,-8.5 -2.1,-16.8 -7.4,-22.8 -4.7,-5.4 -11.1,-8.5 -17.9,-8.9 z m 20.7,31.4 -0.8,11.8 c -1,13.9 -11.8,24.6 -24.3,23.9 l -16.2,-1 c -3.1,-0.2 -6.1,-1.7 -8.2,-4.1 -2.6,-2.9 -3.8,-6.9 -3.6,-11.1 l 1.9,-27.6 c 0.8,-10.9 8.9,-19.4 18.6,-19.4 0.3,0 0.6,0 1,0 l 10.6,0.6 c 5.6,0.3 10.8,3 14.7,7.4 4.5,5.2 6.8,12.3 6.3,19.5 z">
                                                </path>
                                            </g>
                                            <g id="lower_left_first_molar" class="teeth"
                                                transform="translate(-7.0129872,6.2337662)">
                                                <path class="first_molar_background"
                                                    d="m 423.4,412.1 c -14.1,-3 -28.8,7.1 -32.8,22.6 -4,15.5 -0.4,29.1 13.7,32.1 14.1,3.1 28.9,-7.3 32.9,-22.8 4,-15.5 0.4,-28.9 -13.8,-31.9 z">
                                                </path>
                                                <path class="first_molar"
                                                    d="m 423.9,409.8 c -1.8,-0.4 -3.7,-0.6 -5.6,-0.6 -13.7,0 -26.3,10.5 -29.9,24.9 -2.7,10.5 -2,19.4 2,25.8 2.9,4.7 7.5,7.8 13.5,9.1 1.8,0.4 3.7,0.6 5.5,0.6 13.7,0 26.4,-10.5 30.1,-25.1 2.7,-10.4 2,-19.3 -2,-25.6 -2.9,-4.7 -7.5,-7.8 -13.6,-9.1 z m 11.1,33.6 c -3.2,12.5 -14,21.6 -25.6,21.6 -1.5,0 -3.1,-0.2 -4.5,-0.5 -4.8,-1 -8.3,-3.4 -10.5,-7 -3.2,-5.2 -3.7,-13.1 -1.4,-22.3 3.2,-12.4 13.9,-21.4 25.4,-21.4 1.5,0 3.1,0.2 4.6,0.5 4.8,1 8.4,3.4 10.6,7 3.2,5.3 3.7,13.1 1.4,22.1 z">
                                                </path>
                                            </g>
                                            <g id="lower_left_canine" class="teeth"
                                                transform="translate(-5.4545456,15.584416)">
                                                <path class="canine_background"
                                                    d="m 372,490 c 11.1,9.6 26.1,10.9 30.1,7.7 4,-3.2 3.9,-18.2 -5.7,-28.2 -17,-17.8 -41,6.1 -24.4,20.5 z">
                                                </path>
                                                <path class="canine"
                                                    d="m 382.9,460.9 c -7.8,0 -15.1,5 -17.8,12.3 -2.5,6.6 -0.5,13.5 5.4,18.6 8.4,7.3 18.5,9.9 25.1,9.9 2.5,0 5.9,-0.4 8,-2.1 1.9,-1.5 3,-4.4 3.3,-8.2 0.4,-6.1 -1.6,-15.9 -8.7,-23.4 -5.6,-5.8 -11.4,-7.1 -15.3,-7.1 z m 19.4,30.2 c -0.2,2.7 -0.9,4.4 -1.6,4.9 -0.6,0.5 -2.3,1.1 -5.1,1.1 -5.5,0 -14.6,-2.3 -22.1,-8.7 -6,-5.2 -5.1,-10.7 -4.1,-13.5 2,-5.5 7.6,-9.3 13.5,-9.3 4.2,0 8.4,2 11.9,5.7 6.1,6.3 7.8,14.6 7.5,19.8 z">
                                                </path>
                                            </g>
                                            <g id="lower_left_lateral_incisor" class="teeth"
                                                transform="translate(-6.2337664,22.597403)">
                                                <path class="lateral_incisor_background"
                                                    d="m 352.5,486.5 c -8.5,0.1 -12.5,31.2 -8.1,37.3 10,14.7 46.1,0.3 37.5,-19.5 -2.2,-5.2 -22.9,-17.9 -29.4,-17.8 z">
                                                </path>
                                                <path class="lateral_incisor"
                                                    d="m 352.5,484.1 c -2.9,0 -5.4,2.1 -7.4,6.1 -4.6,9.1 -6.7,29 -2.5,34.8 3.1,4.5 8.5,7 15.2,7 9.8,0 20.1,-5.1 24.9,-12.5 3.3,-5.1 3.8,-10.7 1.4,-16.3 -2.7,-5.9 -24.2,-19.1 -31.6,-19.1 z m 26.3,33 c -3.9,6 -12.8,10.4 -21,10.4 -3,0 -8.4,-0.7 -11.4,-5 -2.4,-3.4 -1.7,-21.1 2.9,-30.1 1.1,-2.2 2.4,-3.6 3.4,-3.6 6,0 25.5,12.4 27.2,16.4 1.7,4.1 1.3,8.1 -1.1,11.9 z">
                                                </path>
                                            </g>
                                            <g id="lower_left_central_incisor" class="teeth"
                                                transform="translate(-4.6753248,39.74026)">
                                                <path class="central_incisor_background"
                                                    d="m 319,498.9 c -7.4,-2.1 -20.5,23.3 -18.7,29.7 4,15.1 39.6,12.2 38.4,-6.9 -0.3,-5 -14.1,-21.2 -19.7,-22.8 z">
                                                </path>
                                                <path class="central_incisor"
                                                    d="m 319.6,496.6 c -3.4,-1 -7.5,1.4 -11.9,7.2 -5.1,6.8 -11.3,19.8 -9.7,25.3 1.8,6.9 9.4,11.3 19.4,11.3 7.8,0 15.1,-2.7 19.3,-7.3 3,-3.2 4.5,-7.3 4.2,-11.7 -0.2,-5.9 -14.8,-22.9 -21.3,-24.8 z m 13.9,33.4 c -3.4,3.6 -9.5,5.8 -16,5.8 -5.9,0 -13.4,-2.1 -15,-8 -0.8,-2.6 3,-13.4 8.9,-21.3 3.1,-4.1 5.4,-5.6 6.6,-5.6 0.1,0 0.2,0 0.3,0 4.9,1.4 17.8,17 18.1,20.7 0.2,3.4 -0.8,6.1 -2.9,8.4 z">
                                                </path>
                                            </g>
                                            <g id="lower_right_second_molar" class="teeth"
                                                transform="translate(-14.805195,-2.3376626)">
                                                <path class="second_molar_background"
                                                    d="m 191.5,361.6 c -0.9,-12.5 -10.8,-22.1 -22.1,-21.5 l -10.6,0.6 c -13.9,0.8 -24.2,13.9 -23.2,29.3 l 0.8,11.8 c 1.1,15.2 13,26.8 26.8,26 l 16.2,-1 c 8.4,-0.5 14.6,-8.4 14,-17.7 z">
                                                </path>
                                                <path class="second_molar"
                                                    d="m 193.8,361.5 c -1,-13.7 -11.9,-24.4 -24.5,-23.6 l -10.6,0.6 c -6.8,0.4 -13.2,3.6 -17.9,8.9 -5.3,6 -8,14.4 -7.4,22.8 l 0.8,11.8 c 1.1,15.8 13.3,28.2 27.7,28.2 v 0 c 0.5,0 1,0 1.5,0 l 16.2,-1 c 4.4,-0.3 8.4,-2.3 11.4,-5.7 3.4,-3.8 5.1,-9.1 4.7,-14.4 z m -6.3,39 c -2.2,2.5 -5.1,3.9 -8.2,4.1 l -16.2,1 c -0.4,0 -0.8,0 -1.2,0 v 0 c -12,0 -22.2,-10.5 -23.1,-23.9 L 138,369.9 c -0.5,-7.2 1.8,-14.3 6.3,-19.5 3.9,-4.4 9.1,-7 14.7,-7.4 l 10.6,-0.6 c 0.3,0 0.7,0 1,0 9.7,0 17.9,8.5 18.6,19.4 l 1.9,27.6 c 0.3,4.1 -1,8.2 -3.6,11.1 z">
                                                </path>
                                            </g>
                                            <g id="lower_right_first_molar" class="teeth"
                                                transform="translate(-13.246754,5.4545454)">
                                                <path class="first_molar_background"
                                                    d="m 171.8,412.1 c -14.1,3 -17.8,16.4 -13.8,31.9 4,15.5 18.7,25.9 32.9,22.8 14.1,-3 17.7,-16.6 13.7,-32.1 -4,-15.5 -18.7,-25.7 -32.8,-22.6 z">
                                                </path>
                                                <path class="first_molar"
                                                    d="m 176.9,409.2 c -1.9,0 -3.7,0.2 -5.6,0.6 -6.1,1.3 -10.7,4.4 -13.6,9.1 -3.9,6.4 -4.6,15.2 -2,25.6 3.7,14.5 16.3,25.1 30.1,25.1 v 0 c 1.9,0 3.7,-0.2 5.5,-0.6 6,-1.3 10.6,-4.4 13.5,-9.1 3.9,-6.3 4.6,-15.5 2,-25.8 -3.7,-14.4 -16.3,-24.9 -29.9,-24.9 z m 24,48.3 c -2.2,3.6 -5.8,6 -10.5,7 -1.5,0.3 -3,0.5 -4.5,0.5 v 0 c -11.6,0 -22.4,-9.1 -25.6,-21.6 -2.3,-9 -1.8,-16.9 1.4,-22 2.3,-3.6 5.8,-6 10.6,-7 1.5,-0.3 3.1,-0.5 4.6,-0.5 11.6,0 22.3,9 25.4,21.4 2.3,9.1 1.8,17 -1.4,22.2 z">
                                                </path>
                                            </g>
                                            <g id="lower_right_canine" class="teeth"
                                                transform="translate(-11.688312,14.805195)">
                                                <path class="canine_background"
                                                    d="m 198.7,469.6 c -9.5,10 -9.7,25 -5.7,28.2 4,3.2 19,1.9 30.1,-7.7 16.7,-14.5 -7.3,-38.4 -24.4,-20.5 z">
                                                </path>
                                                <path class="canine"
                                                    d="m 212.2,460.9 c -3.9,0 -9.6,1.2 -15.2,7.1 -7.1,7.5 -9.1,17.2 -8.7,23.4 0.3,3.8 1.4,6.7 3.3,8.2 2.1,1.7 5.5,2.1 8,2.1 6.6,0 16.7,-2.6 25.1,-9.9 5.8,-5.1 7.8,-12 5.4,-18.6 -2.8,-7.2 -10.1,-12.3 -17.9,-12.3 z m 9.4,27.4 c -7.4,6.4 -16.5,8.7 -22.1,8.7 -2.8,0 -4.5,-0.5 -5.1,-1.1 -0.6,-0.5 -1.4,-2.2 -1.6,-4.9 -0.4,-5.2 1.4,-13.5 7.5,-19.8 3.5,-3.7 7.7,-5.7 11.9,-5.7 5.9,0 11.4,3.8 13.5,9.3 1.1,2.8 1.9,8.3 -4.1,13.5 z">
                                                </path>
                                            </g>
                                            <g id="lower_right_lateral_incisor" class="teeth"
                                                transform="translate(-12.467533,21.818182)">
                                                <path class="lateral_incisor_background"
                                                    d="m 242.7,486.5 c -6.5,-0.1 -27.2,12.7 -29.4,17.8 -8.6,19.8 27.5,34.1 37.5,19.5 4.4,-6.2 0.4,-37.3 -8.1,-37.3 z">
                                                </path>
                                                <path class="lateral_incisor"
                                                    d="m 242.6,484.1 c -7.4,0 -28.8,13.1 -31.5,19.2 -2.4,5.6 -1.9,11.2 1.4,16.3 4.8,7.3 15.1,12.5 24.9,12.5 0,0 0,0 0,0 6.7,0 12.1,-2.5 15.2,-7 4.2,-5.9 2.1,-25.8 -2.5,-34.9 -2,-4 -4.5,-6 -7.5,-6.1 z m 6.2,38.4 c -3,4.3 -8.4,5 -11.4,5 0,0 0,0 0,0 -8.2,0 -17.1,-4.4 -21,-10.4 -2.5,-3.8 -2.8,-7.8 -1,-11.9 1.7,-4 21.3,-16.4 27.3,-16.4 1,0 2.2,1.3 3.4,3.6 4.5,8.9 5.2,26.7 2.7,30.1 z">
                                                </path>
                                            </g>
                                            <g id="lower_right_central_incisor" class="teeth"
                                                transform="translate(-10.909091,39.74026)">
                                                <path class="central_incisor_background"
                                                    d="m 276.2,498.9 c -5.6,1.6 -19.4,17.8 -19.7,22.8 -1.2,19.1 34.4,22 38.4,6.9 1.8,-6.4 -11.3,-31.9 -18.7,-29.7 z">
                                                </path>
                                                <path class="central_incisor"
                                                    d="m 275.5,496.6 c -6.4,1.9 -21,18.8 -21.4,24.9 -0.3,4.4 1.2,8.5 4.2,11.7 4.3,4.6 11.5,7.3 19.3,7.3 v 0 c 10,0 17.6,-4.4 19.4,-11.3 1.6,-5.5 -4.6,-18.5 -9.7,-25.3 -4.3,-5.8 -8.3,-8.3 -11.8,-7.3 z m 17.1,31.4 c -1.5,5.8 -9,7.9 -14.9,7.9 v 0 c -6.5,0 -12.6,-2.2 -16,-5.8 -2.2,-2.3 -3.2,-5.1 -3,-8.3 0.2,-3.7 13.2,-19.3 18.1,-20.7 0.1,0 0.2,0 0.3,0 1.2,0 3.5,1.5 6.6,5.6 5.9,7.8 9.7,18.6 8.9,21.3 z">
                                                </path>
                                            </g>
                                        </g>
                                    </svg><span class="teeth_side left">{{ __('Left') }}</span><span
                                        class="teeth_side right">{{ __('Right') }}</span><span class="teeth_side upper">{{ __('Upper teeth') }}</span><span class="teeth_side lower">{{ __('Lower teeth') }}</span></div>
                            </div>

                            <div class="teething-legend">
                                <span class="legend-chip chip-central">{{ __('Central Incisor') }}</span>
                                <span class="legend-chip chip-lateral">{{ __('Lateral Incisor') }}</span>
                                <span class="legend-chip chip-canine">{{ __('Canine') }}</span>
                                <span class="legend-chip chip-first">{{ __('First Molar') }}</span>
                                <span class="legend-chip chip-second">{{ __('Second Molar') }}</span>
                            </div>
                        </div>

                        <div class="teething-detail d-none" data-teething-detail>
                            <div class="teething-detail-actions">
                                <button type="button" class="btn btn-outline-secondary btn-sm teething-back-button"
                                    data-teething-back>{{ __('Back to teeth') }}</button>
                            </div>
                            <div class="teething-detail-header">
                                <button type="button" class="btn btn-link p-0 teething-date-link"
                                    data-teething-date>{{ __('Wed, 18 Mar, 2026') }}</button>
                                <span class="teething-time-sep">{{ __('at') }}</span>
                                <button type="button" class="btn btn-link p-0 teething-date-link"
                                    data-teething-time>5:08 PM</button>
                                <i class="fa-regular fa-clock teething-time-icon" aria-hidden="true"></i>
                                <input type="date" name="teething_date" class="message-picker"
                                    data-teething-date-input>
                                <input type="time" name="teething_time" class="message-picker"
                                    data-teething-time-input>
                            </div>

                            <div class="teething-tooth-name" data-teething-name>{{ __('Tooth') }}</div>
                            <hr class="teething-divider">

                            <div class="teething-toggle-row">
                                <label class="form-check form-switch teething-switch">
                                    <input class="form-check-input" type="checkbox" id="teethingErupted"
                                        name="teething_erupted" value="1">
                                    <span class="form-check-label">{{ __('Erupted') }}</span>
                                </label>
                                <span class="teething-date-label" data-teething-selected-date>{{ __('18 Mar 2026') }}</span>
                            </div>
                            <div class="teething-toggle-row">
                                <label class="form-check form-switch teething-switch">
                                    <input class="form-check-input" type="checkbox" id="teethingLost"
                                        name="teething_lost" value="1">
                                    <span class="form-check-label">{{ __('Lost') }}</span>
                                </label>
                            </div>

                            <div class="teething-upload">
                                <label class="teething-upload-box">
                                    <input type="file" class="d-none" multiple accept="image/*,.heic,.heif"
                                        name="teething_images[]" data-teething-images>
                                    <span class="teething-upload-plus">+</span>
                                    <span class="teething-upload-label">{{ __('Add Photo') }}</span>
                                </label>
                                <div class="message-upload-preview" data-teething-preview></div>
                                <div class="d-none" data-teething-remove-inputs></div>
                            </div>

                            <button type="button" class="btn btn-link p-0 teething-add-note" data-teething-add-note>{{ __('Add Note') }}</button>
                            <div class="teething-note-textarea d-none" data-teething-note-textarea>
                                <label class="form-label">{{ __('Note:') }}</label>
                                <textarea class="form-control form-control-sm" rows="3" name="teething_note_extra" data-teething-note-extra></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary d-none" data-teething-back
                            data-teething-detail-only>{{ __('Back to teeth') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        <button type="button" class="btn btn-outline-secondary"
                            data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

