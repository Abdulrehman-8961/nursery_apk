<div class="section-card settings-sidebar" aria-label="Settings sidebar">
    <div class="settings-sidebar-title">
        <i class="fa-solid fa-gear" aria-hidden="true"></i>
        <span>Nursery Settings</span>
    </div>
        <div class="settings-sidebar-body">
            <div class="settings-sidebar-section">
                <div class="settings-sidebar-heading">Customization</div>
                <a class="settings-sidebar-link {{ request()->routeIs('home.customize') ? 'active' : '' }}" href="{{ route('home.customize') }}">Customize Home</a>
                <a class="settings-sidebar-link {{ request()->routeIs('labels.customize') ? 'active' : '' }}" href="{{ route('labels.customize') }}">Customize Labels</a>
            </div>
            <div class="settings-sidebar-section mt-3">
                <div class="settings-sidebar-heading">Inventory</div>
                <a class="settings-sidebar-link {{ request()->routeIs('low-stock.*') ? 'active' : '' }}" href="{{ route('low-stock.index') }}">Low Stock</a>
            </div>
            <div class="settings-sidebar-section mt-3">
                <div class="settings-sidebar-heading">Safety</div>
                <a class="settings-sidebar-link {{ request()->routeIs('risk-assessment-items.*') ? 'active' : '' }}" href="{{ route('risk-assessment-items.index') }}">Customize Risk Assessment</a>
            </div>
        </div>
</div>
