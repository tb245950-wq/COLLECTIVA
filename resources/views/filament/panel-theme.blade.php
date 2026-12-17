<style>
    .fi-body.fi-panel-admin,
    .fi-body.fi-panel-participant {
        background: #fff;
    }

    .fi-body.fi-panel-admin .fi-page-header-heading,
    .fi-body.fi-panel-participant .fi-page-header-heading {
        letter-spacing: -0.025em;
    }

    .fi-body.fi-panel-admin .collectiva-admin-settings {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 21rem), 1fr));
        gap: 1.25rem;
        align-items: start;
    }

    .fi-body.fi-panel-admin .collectiva-admin-section-content {
        display: grid;
        justify-items: start;
        gap: 1rem;
        line-height: 1.6;
    }

    .fi-body.fi-panel-admin .collectiva-admin-readiness-edition {
        margin-bottom: 1rem;
        color: #37265f;
        font-size: 1.125rem;
        font-weight: 700;
    }

    .fi-body.fi-panel-admin .collectiva-admin-checks { display: grid; gap: .75rem; }
    .fi-body.fi-panel-admin .collectiva-admin-check {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .5rem 1rem;
        padding: .75rem 0;
        border-bottom: 1px solid #e6e1f5;
    }
    .fi-body.fi-panel-admin .collectiva-admin-check p { margin-top: .25rem; font-size: .875rem; color: #526168; }
    .dark .fi-body.fi-panel-admin .collectiva-admin-readiness-edition { color: #e6e1f5; }
    .dark .fi-body.fi-panel-admin .collectiva-admin-check { border-color: #433a58; }
    .dark .fi-body.fi-panel-admin .collectiva-admin-check p { color: #b8c1c5; }

    .fi-body.fi-panel-admin .fi-sidebar-nav-groups,
    .fi-body.fi-panel-participant .fi-sidebar-nav-groups {
        gap: 1rem;
    }

    .fi-body.fi-panel-admin .fi-wi-stats-overview-stat,
    .fi-body.fi-panel-participant .fi-wi-stats-overview-stat {
        border-top: 3px solid #5b4b9a;
    }

    .dark .fi-body.fi-panel-admin,
    .dark .fi-body.fi-panel-participant {
        background: #101018;
        color: #f5f3fb;
    }

    .dark .fi-body.fi-panel-admin .fi-sidebar,
    .dark .fi-body.fi-panel-participant .fi-sidebar,
    .dark .fi-body.fi-panel-admin .fi-topbar,
    .dark .fi-body.fi-panel-participant .fi-topbar {
        background: #191924;
    }

    .dark .fi-body.fi-panel-admin .fi-wi-stats-overview-stat,
    .dark .fi-body.fi-panel-participant .fi-wi-stats-overview-stat {
        background: #222231;
        border-top-color: #fbb83b;
    }

    .fi-body.fi-panel-participant .collectiva-intro,
    .fi-body.fi-panel-participant .collectiva-footnote {
        color: #526168;
        line-height: 1.6;
    }

    .fi-body.fi-panel-participant .collectiva-portal-name { color: #37265f; font-size: .8rem; font-weight: 800; white-space: nowrap; }
    .dark .fi-body.fi-panel-participant .collectiva-portal-name { color: #e6e1f5; }

    .fi-body.fi-panel-participant .collectiva-footnote { font-size: .875rem; }
    .fi-body.fi-panel-participant { background: #f6f7fc; }
    .fi-body.fi-panel-participant .fi-page-header-heading { color: #37265f; font-weight: 800; }
    .fi-body.fi-panel-participant .fi-section { border-radius: 1rem; }
    .fi-body.fi-panel-participant .collectiva-participant-banner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.5rem; border-radius: 1rem; background: #e6e1f5; color: #37265f; }
    .fi-body.fi-panel-participant .collectiva-banner-edition { display: grid; gap: .2rem; min-width: 13rem; }
    .fi-body.fi-panel-participant .collectiva-banner-edition span { font-size: .75rem; font-weight: 700; }
    .fi-body.fi-panel-participant .collectiva-history-banner { display: flex; align-items: center; justify-content: space-between; gap: 1rem; overflow: hidden; min-height: 9rem; padding: 1.5rem 2rem; border-radius: 1rem; background: linear-gradient(120deg, #e6e1f5, #cdd6fa); color: #37265f; }
    .fi-body.fi-panel-participant .collectiva-history-banner h2 { font-size: 1.5rem; font-weight: 800; }
    .fi-body.fi-panel-participant .collectiva-history-banner p { max-width: 32rem; margin-top: .4rem; line-height: 1.5; }
    .fi-body.fi-panel-participant .collectiva-history-banner img { width: 9rem; max-height: 8rem; object-fit: contain; }
    .fi-body.fi-panel-participant .collectiva-information-hero { display: flex; align-items: center; justify-content: space-between; min-height: 9rem; padding: 1.5rem 2rem; overflow: hidden; border-radius: 1rem; background: linear-gradient(120deg, #37265f, #5b4b9a); color: white; }
    .fi-body.fi-panel-participant .collectiva-information-hero span { display: block; font-weight: 700; font-size: .8rem; }
    .fi-body.fi-panel-participant .collectiva-information-hero strong { display: block; margin-top: .5rem; font-size: clamp(1.3rem, 3vw, 2rem); font-weight: 800; line-height: 1.1; }
    .fi-body.fi-panel-participant .collectiva-information-hero img { width: 10rem; max-height: 9rem; object-fit: contain; }
    .fi-body.fi-panel-participant .collectiva-information-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1rem; }
    @media (min-width: 64rem) { .fi-body.fi-panel-participant .collectiva-information-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .fi-body.fi-panel-participant .collectiva-information-list { display: grid; gap: .8rem; }
    .fi-body.fi-panel-participant .collectiva-information-list > :is(a, div) { display: grid; gap: .2rem; padding-bottom: .6rem; border-bottom: 1px solid #e6e1f5; }
    .fi-body.fi-panel-participant .collectiva-information-list span { color: #526168; font-size: .8rem; }
    .fi-body.fi-panel-participant .collectiva-information-list .collectiva-information-link { color: #5b4b9a; font-weight: 700; border: 0; }
    .fi-body.fi-panel-participant .collectiva-information-guides { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-information-guides a { display: flex; justify-content: space-between; gap: .5rem; padding: 1rem; border-radius: .75rem; background: #f4f1fa; color: #37265f; font-weight: 700; }
    .fi-body.fi-panel-participant .collectiva-information-note { padding: 1rem; border-radius: .75rem; background: #e6e1f5; color: #37265f; line-height: 1.5; }
    .fi-body.fi-panel-participant .collectiva-information-note p { margin-top: .4rem; }
    .fi-body.fi-panel-participant .collectiva-information-heading { font-size: 1.25rem; font-weight: 800; }
    @media (max-width: 40rem) { .fi-body.fi-panel-participant .collectiva-history-banner { padding: 1.25rem; } .fi-body.fi-panel-participant .collectiva-history-banner img { width: 5rem; } }
    .fi-body.fi-panel-participant .collectiva-participant-banner strong { font-size: 1.1rem; }
    .fi-body.fi-panel-participant .collectiva-participant-banner p { margin-top: .35rem; line-height: 1.5; }
    .fi-body.fi-panel-participant .collectiva-profile-layout { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; align-items: start; }
    .fi-body.fi-panel-participant .collectiva-profile-banner { display: flex; align-items: center; justify-content: space-between; gap: 1rem; overflow: hidden; min-height: 6rem; padding: 1rem 1.5rem; border-radius: 1rem; background: linear-gradient(110deg, #f1eefb, #cdd6fa); color: #37265f; }
    .fi-body.fi-panel-participant .collectiva-profile-banner strong { font-size: 1.2rem; font-weight: 800; }
    .fi-body.fi-panel-participant .collectiva-profile-banner p { margin-top: .3rem; }
    .fi-body.fi-panel-participant .collectiva-profile-banner img { width: 7rem; max-height: 5rem; object-fit: contain; }
    .fi-body.fi-panel-participant .collectiva-profile-card { display: grid; justify-items: center; gap: .75rem; padding: 1.5rem; border: 1px solid #e6e1f5; border-radius: 1rem; background: white; text-align: center; color: #37265f; }
    .fi-body.fi-panel-participant .collectiva-profile-avatar { display: grid; place-items: center; width: 9rem; height: 9rem; border: 4px solid white; outline: 1px solid #d8d2ee; border-radius: 50%; object-fit: cover; background: #e6e1f5; color: #5b4b9a; font-size: 3rem; font-weight: 800; }
    .fi-body.fi-panel-participant .collectiva-profile-details { min-width: 0; }
    .fi-body.fi-panel-participant .collectiva-profile-actions { display: flex; justify-content: flex-end; margin-top: 1rem; }
    .fi-body.fi-panel-participant .collectiva-profile-photo-link { color: #5b4b9a; font-size: .875rem; font-weight: 700; text-decoration: underline; }
    .dark .fi-body.fi-panel-participant .collectiva-profile-photo-link { color: #d3c9ef; }
    .fi-body.fi-panel-participant .collectiva-profile-card span { padding: .25rem .75rem; border-radius: 999px; background: #e6e1f5; font-size: .8rem; }
    .fi-body.fi-panel-participant .collectiva-profile-card p { border-top: 1px solid #e6e1f5; padding-top: 1rem; font-size: .875rem; line-height: 1.5; }
    @media (min-width: 64rem) { .fi-body.fi-panel-participant .collectiva-profile-layout { grid-template-columns: 16rem minmax(0, 1fr); } }
    .dark .fi-body.fi-panel-participant .collectiva-profile-card { background: #222231; color: #f5f3fb; border-color: #433a58; }
    .dark .fi-body.fi-panel-participant .collectiva-profile-card span { color: #37265f; }
    .dark .fi-body.fi-panel-participant .fi-page-header-heading { color: #e6e1f5; }
    .fi-body.fi-panel-participant .collectiva-settings-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 21rem), 1fr));
        gap: 1.25rem;
        align-items: start;
    }
    .fi-body.fi-panel-participant .collectiva-help-list { display: grid; gap: 1rem; }
    .fi-body.fi-panel-participant .collectiva-registration-summary { display: grid; gap: 1.25rem; padding: 1.5rem; border: 1px solid #e6e1f5; border-radius: 1rem; background: white; }
    .fi-body.fi-panel-participant .collectiva-registration-heading { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-registration-heading span, .fi-body.fi-panel-participant .collectiva-registration-meta span { display: block; font-size: .8rem; color: #526168; }
    .fi-body.fi-panel-participant .collectiva-registration-heading h2 { color: #37265f; font-size: 1.3rem; font-weight: 700; }
    .fi-body.fi-panel-participant .collectiva-registration-meta { display: flex; flex-wrap: wrap; gap: 1rem 3rem; }
    .fi-body.fi-panel-participant .collectiva-registration-meta small, .fi-body.fi-panel-participant .collectiva-registration-journey small { display: block; font-size: .8rem; }
    .fi-body.fi-panel-participant .collectiva-registration-journey { display: flex; flex-wrap: wrap; gap: 1rem 2rem; }
    .fi-body.fi-panel-participant .collectiva-registration-journey li { display: flex; align-items: center; gap: .5rem; }
    .fi-body.fi-panel-participant .collectiva-registration-journey li > span { display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 50%; background: #e6e1f5; color: #37265f; font-weight: 700; }
    .fi-body.fi-panel-participant .collectiva-status-history { border-left: 2px solid #d7d1e8; padding-left: 1rem; }
    .fi-body.fi-panel-participant :is(.collectiva-checklist, .collectiva-guide-content details) summary { cursor: pointer; font-weight: 700; }
    .fi-body.fi-panel-participant :is(.collectiva-checklist, .collectiva-guide-content details) ul { display: grid; gap: .4rem; margin-top: .75rem; padding-left: 1.25rem; list-style: disc; }
    .fi-body.fi-panel-participant .collectiva-guide-nav { display: flex; flex-wrap: wrap; gap: .5rem; }
    .fi-body.fi-panel-participant .collectiva-guide-nav a { padding: .6rem .8rem; border: 1px solid #d7d1e8; border-radius: .7rem; color: #5b4b9a; font-weight: 700; }
    .fi-body.fi-panel-participant .collectiva-guide-list, .fi-body.fi-panel-participant .collectiva-guide-content { display: grid; gap: 1rem; }
    .fi-body.fi-panel-participant .collectiva-guide-content details { padding: .75rem 0; border-top: 1px solid #e6e1f5; }
    .fi-body.fi-panel-participant .collectiva-guide-content a { color: #5b4b9a; text-decoration: underline; font-weight: 600; }
    .fi-body.fi-panel-participant .collectiva-theme-options { display: flex; flex-wrap: wrap; gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-theme-options button { display: grid; gap: .5rem; min-width: 6rem; padding: .65rem; text-align: left; border: 1px solid #d7d1e8; border-radius: .75rem; font-weight: 600; }
    .fi-body.fi-panel-participant .collectiva-theme-options button[aria-pressed="true"] { outline: 2px solid #5b4b9a; outline-offset: 1px; }
    .fi-body.fi-panel-participant .collectiva-theme-preview { display: block; width: 5rem; height: 2.5rem; border: 1px solid #c9c3d9; border-radius: .35rem; }
    .fi-body.fi-panel-participant .collectiva-theme-preview.is-light { background: linear-gradient(90deg, #e6e1f5 30%, white 30%); }
    .fi-body.fi-panel-participant .collectiva-theme-preview.is-dark { background: linear-gradient(90deg, #37265f 30%, #222231 30%); }
    .fi-body.fi-panel-participant .collectiva-theme-preview.is-system { background: linear-gradient(90deg, #e6e1f5 50%, #222231 50%); }
    .dark .fi-body.fi-panel-participant .collectiva-registration-summary { background: #222231; border-color: #433a58; }
    .dark .fi-body.fi-panel-participant :is(.collectiva-registration-heading h2, .collectiva-guide-nav a, .collectiva-guide-content a) { color: #e6e1f5; }
    .dark .fi-body.fi-panel-participant :is(.collectiva-registration-heading span, .collectiva-registration-meta span) { color: #c9c3d9; }
    .fi-body.fi-panel-participant :is(.collectiva-guide-nav a, .collectiva-theme-options button, .collectiva-checklist summary, .collectiva-guide-content summary):focus-visible { outline: 3px solid #fbb83b; outline-offset: 2px; }
    .fi-body.fi-panel-participant .collectiva-detail-intro { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; justify-content: space-between; line-height: 1.6; }
    .fi-body.fi-panel-participant .collectiva-detail-intro > div { flex: 1 1 20rem; }
    .fi-body.fi-panel-participant .collectiva-detail-intro img { width: 10rem; max-width: 100%; height: auto; }
    .fi-body.fi-panel-participant .collectiva-detail-list { display: grid; gap: .75rem; padding-left: 1.2rem; list-style: disc; line-height: 1.5; }
    .fi-body.fi-panel-participant .collectiva-help-list details { padding: .75rem 0; border-bottom: 1px solid #e6e1f5; }
    .fi-body.fi-panel-participant .collectiva-help-list details:last-child { border-bottom: 0; }
    .fi-body.fi-panel-participant .collectiva-help-list summary { cursor: pointer; font-weight: 600; }
    .fi-body.fi-panel-participant .collectiva-help-list details p { margin-top: .75rem; line-height: 1.6; }
    .fi-body.fi-panel-participant .collectiva-help-list a { display: inline-block; margin-top: .5rem; color: #5b4b9a; text-decoration: underline; }
    .dark .fi-body.fi-panel-participant .collectiva-help-list a { color: #d3c9ef; }
    .fi-body.fi-panel-participant .collectiva-filter-button { padding: .6rem 1rem; border: 1px solid #d7d1e8; border-radius: .75rem; font-weight: 600; }
    .fi-body.fi-panel-participant .collectiva-filter-button[aria-pressed="true"] { background: #5b4b9a; color: white; border-color: #5b4b9a; }
    .fi-body.fi-panel-participant .collectiva-agenda-group { display: grid; gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-agenda-group h2 { color: #5b4b9a; font-weight: 700; }
    .fi-body.fi-panel-participant .collectiva-agenda-item { display: grid; gap: .4rem; padding: 1rem 1.25rem; border: 1px solid #e6e1f5; border-left: 4px solid #5b4b9a; border-radius: .75rem; background: white; }
    .fi-body.fi-panel-participant .collectiva-agenda-item p { font-size: .875rem; }
    .dark .fi-body.fi-panel-participant .collectiva-agenda-item { background: #222231; border-color: #514675; }
    .fi-body.fi-panel-participant .collectiva-information-filters { display: flex; flex-wrap: wrap; gap: 1rem; }
    .fi-body.fi-panel-participant .collectiva-information-filters label { display: grid; gap: .35rem; flex: 1 1 15rem; font-weight: 600; font-size: .875rem; }
    .fi-body.fi-panel-participant .collectiva-information-filters :is(input, select) { width: 100%; border: 1px solid #bdb5d3; border-radius: .65rem; padding: .65rem .75rem; background: white; color: #22353b; }
    .dark .fi-body.fi-panel-participant .collectiva-information-filters :is(input, select) { background: #222231; color: white; }
    .fi-body.fi-panel-participant :is(.collectiva-filter-button, .collectiva-information-filters input, .collectiva-information-filters select):focus-visible { outline: 3px solid #fbb83b; outline-offset: 2px; }
    .fi-body.fi-panel-participant .collectiva-competition-layout { container-type: inline-size; margin-top: 1.25rem; }
    .fi-body.fi-panel-participant .collectiva-competition-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; align-items: stretch; }
    @container (min-width: 46rem) {
        .fi-body.fi-panel-participant .collectiva-competition-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @container (min-width: 68rem) {
        .fi-body.fi-panel-participant .collectiva-competition-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    .fi-body.fi-panel-participant .collectiva-competition-card { height: 100%; display: flex; flex-direction: column; }
    .fi-body.fi-panel-participant .collectiva-competition-selected { outline: 2px solid #86d8ae; }
    .fi-body.fi-panel-participant .collectiva-competition-card > .fi-section-content-ctn,
    .fi-body.fi-panel-participant .collectiva-competition-card > .fi-section-content-ctn > .fi-section-content { flex: 1; display: flex; flex-direction: column; }
    .fi-body.fi-panel-participant .collectiva-competition-art {
        display: block;
        width: 100%;
        max-height: 11rem;
        object-fit: contain;
        background: #f6f3fc;
        border-radius: .75rem;
    }
    .fi-body.fi-panel-participant .collectiva-card-body,
    .fi-body.fi-panel-participant .collectiva-section-content { display: grid; gap: 1rem; margin-top: 1rem; line-height: 1.6; }
    .fi-body.fi-panel-participant .collectiva-competition-card .collectiva-card-body { flex: 1; display: flex; flex-direction: column; gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-competition-card .fi-badge { width: max-content; max-width: 100%; justify-self: start; }
    .fi-body.fi-panel-participant .collectiva-next-step .fi-badge,
    .fi-body.fi-panel-participant .collectiva-section-content .fi-badge { width: max-content; max-width: 100%; justify-self: start; }
    .fi-body.fi-panel-participant .fi-section { min-width: 0; }
    .fi-body.fi-panel-participant .fi-section-content { min-width: 0; overflow-wrap: anywhere; }
    .fi-body.fi-panel-participant .collectiva-competition-card .collectiva-card-action,
    .fi-body.fi-panel-participant .collectiva-competition-card .collectiva-unavailable { align-self: end; margin-top: auto; }
    .fi-body.fi-panel-participant .collectiva-card-heading { display: flex; flex-wrap: wrap; align-items: start; justify-content: space-between; gap: .5rem; }
    .fi-body.fi-panel-participant .collectiva-card-heading h2,
    .fi-body.fi-panel-participant .collectiva-next-title { font-size: 1.25rem; line-height: 1.35; font-weight: 700; color: #37265f; }
    .fi-body.fi-panel-participant .collectiva-card-facts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-card-facts dt { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #526168; }
    .fi-body.fi-panel-participant .collectiva-card-facts dd { overflow-wrap: anywhere; font-weight: 600; }
    .fi-body.fi-panel-participant .collectiva-card-action { width: 100%; white-space: normal; text-align: center; }
    .fi-body.fi-panel-participant .collectiva-unavailable { padding: .75rem; border-radius: .75rem; background: #f4f1fa; color: #37265f; font-size: .875rem; }
    .fi-body.fi-panel-participant .collectiva-actions { display: flex; flex-wrap: wrap; gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-next-step { display: flex; justify-content: space-between; align-items: center; gap: 1rem; }
    .fi-body.fi-panel-participant .collectiva-next-step > div { display: grid; gap: .75rem; }
    .fi-body.fi-panel-participant .collectiva-next-step img { flex: none; max-width: 25%; height: auto; }
    .fi-body.fi-panel-participant .collectiva-next-recommendation { font-weight: 600; }
    .fi-body.fi-panel-participant .collectiva-eyebrow { font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #5b4b9a; }
    .fi-body.fi-panel-participant .collectiva-wizard-guidance { display: grid; gap: .75rem; line-height: 1.6; }
    .fi-body.fi-panel-participant .collectiva-wizard-guidance ul { list-style: disc; padding-left: 1.25rem; }
    .fi-body.fi-panel-participant .collectiva-wizard-guidance a { color: #5b4b9a; font-weight: 700; text-decoration: underline; }
    .fi-body.fi-panel-participant [data-collectiva-upload] { display: grid; gap: .75rem; margin-top: 1rem; }
    .fi-body.fi-panel-participant .collectiva-document-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .75rem;
        margin-top: .75rem;
        padding: .75rem;
        border: 1px solid #e6e1f5;
        border-radius: .75rem;
        overflow-wrap: anywhere;
    }
    .fi-body.fi-panel-participant .collectiva-document-actions { display: flex; flex-wrap: wrap; gap: .75rem; }
    .dark .fi-body.fi-panel-participant .collectiva-document-row { border-color: #433a58; }
    .fi-body.fi-panel-participant [data-collectiva-upload] label { display: grid; gap: .375rem; font-weight: 600; }
    .fi-body.fi-panel-participant [data-collectiva-upload] input,
    .fi-body.fi-panel-participant [data-collectiva-upload] select { width: 100%; min-width: 0; border: 1px solid #a7a2b5; border-radius: .625rem; padding: .625rem; background: #fff; color: #22353b; }
    .fi-body.fi-panel-participant [data-collectiva-upload] progress { width: 100%; accent-color: #5b4b9a; }
    .fi-body.fi-panel-participant [data-collectiva-upload] [data-upload-submit] { border-radius: .625rem; background: #5b4b9a; color: #fff; font-weight: 700; padding: .625rem 1rem; }
    .fi-body.fi-panel-participant [data-collectiva-upload] :is(input, select, button):focus-visible,
    .fi-body.fi-panel-participant .collectiva-wizard-guidance a:focus-visible { outline: 3px solid #fbb83b; outline-offset: 2px; }
    .dark .fi-body.fi-panel-participant .collectiva-intro,
    .dark .fi-body.fi-panel-participant .collectiva-footnote,
    .dark .fi-body.fi-panel-participant .collectiva-card-facts dt { color: #b8c1c5; }
    .dark .fi-body.fi-panel-participant .collectiva-card-heading h2,
    .dark .fi-body.fi-panel-participant .collectiva-next-title,
    .dark .fi-body.fi-panel-participant .collectiva-eyebrow { color: #e6e1f5; }
    .dark .fi-body.fi-panel-participant .collectiva-unavailable { background: #2a2439; color: #e6e1f5; }
    .dark .fi-body.fi-panel-participant .collectiva-competition-art { background: #2a2439; }
    .dark .fi-body.fi-panel-participant [data-collectiva-upload] :is(input, select) { background: #222231; color: #f5f3fb; border-color: #746b8f; }
    .dark .fi-body.fi-panel-participant .collectiva-wizard-guidance a { color: #d3c9ef; }
    @media (max-width: 390px) {
        .fi-body.fi-panel-participant .collectiva-next-step img { display: none; }
        .fi-body.fi-panel-participant .collectiva-card-facts { grid-template-columns: 1fr; }
    }
    .collectiva-dashboard { --db-ink: #17142a; --db-muted: #625d79; --db-line: #e3def2; --db-surface: #fff; --db-soft: #f0ebfc; display: grid; gap: 1.25rem; color: var(--db-ink); }
    .collectiva-dashboard * { min-width: 0; }
    .collectiva-dashboard a:focus-visible, .collectiva-dashboard button:focus-visible { outline: 3px solid #fbb83b; outline-offset: 3px; }
    .collectiva-dashboard-welcome { display: grid; gap: .25rem; padding: .1rem .2rem; }
    .collectiva-dashboard-welcome h1 { font-size: clamp(1.5rem, 2.4vw, 2rem); line-height: 1.25; font-weight: 800; letter-spacing: -.035em; }
    .collectiva-dashboard-welcome p { color: var(--db-muted); line-height: 1.5; }
    .collectiva-dashboard-hero { position: relative; isolation: isolate; display: flex; align-items: center; min-height: 11rem; overflow: hidden; border-radius: 1rem; background: radial-gradient(circle at 76% 18%, #8f1eae 0, transparent 28%), linear-gradient(115deg, #292067 2%, #372081 55%, #6f31bb 100%); color: #fff; }
    .collectiva-dashboard-hero::before { position: absolute; z-index: -1; inset: 0; content: ''; opacity: .3; background-image: linear-gradient(90deg, transparent 97%, #b5e8f2 100%), linear-gradient(0deg, transparent 97%, #b5e8f2 100%); background-size: 4.5rem 4.5rem; transform: perspective(12rem) rotateX(12deg); }
    .collectiva-dashboard-hero::after { position: absolute; right: 14%; top: -3rem; width: 14rem; height: 14rem; border: 1px solid #d9b9ff80; border-radius: 50%; box-shadow: 0 0 0 2rem #a776dc24, 0 0 0 4rem #a776dc18; content: ''; }
    .collectiva-dashboard-hero-copy { position: relative; z-index: 2; padding: 1.5rem clamp(1.5rem, 5vw, 4rem); }
    .collectiva-dashboard-hero-copy p { margin-bottom: .3rem; font-weight: 800; }
    .collectiva-dashboard-hero-copy strong { font-family: 'Archivo Black', sans-serif; font-size: clamp(1.6rem, 3vw, 2.7rem); line-height: 1.05; letter-spacing: -.04em; }
    .collectiva-dashboard-hero-copy span { display: block; width: 5rem; height: .25rem; margin-top: .85rem; border-radius: 1rem; background: #d6adff; }
    .collectiva-dashboard-hero img { position: absolute; z-index: 1; right: 2%; bottom: -25%; width: min(43%, 26rem); height: 150%; object-fit: contain; object-position: bottom right; filter: drop-shadow(0 0 1.2rem #a269e9); }
    .collectiva-dashboard-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; }
    .collectiva-dashboard-card { display: flex; flex-direction: column; min-height: 13rem; overflow: hidden; border: 1px solid var(--db-line); border-radius: 1rem; background: var(--db-surface); box-shadow: 0 .2rem .5rem #37265f0d; }
    .collectiva-dashboard-card h2 { display: flex; align-items: center; gap: .65rem; padding: .9rem 1.1rem; border-bottom: 1px solid var(--db-line); color: #37265f; font-size: 1rem; font-weight: 800; }
    .collectiva-dashboard-card h2 > svg { width: 1.4rem; height: 1.4rem; flex: none; color: #7046c3; }
    .collectiva-dashboard-card h2 > a { margin-left: auto; color: #5b4b9a; font-size: .8rem; font-weight: 700; white-space: nowrap; }
    .collectiva-dashboard-card-body { display: flex; flex: 1; flex-direction: column; gap: .8rem; padding: 1rem 1.15rem; }
    .collectiva-dashboard-registration-top { display: flex; align-items: center; gap: .8rem; }
    .collectiva-dashboard-competition-art { width: 3.2rem; height: 3.2rem; flex: none; object-fit: contain; }
    .collectiva-dashboard-registration-name { display: grid; gap: .1rem; flex: 1; }
    .collectiva-dashboard-registration-name strong, .collectiva-dashboard-agenda > strong { font-size: 1.15rem; font-weight: 800; }
    .collectiva-dashboard-registration-name span { color: var(--db-muted); }
    .collectiva-dashboard-registration-top .fi-badge { width: max-content; flex: none; }
    .collectiva-dashboard-code { display: flex; flex-wrap: wrap; align-items: center; gap: .3rem .7rem; margin-top: auto; color: var(--db-muted); font-size: .8rem; }
    .collectiva-dashboard-code strong { color: var(--db-ink); overflow-wrap: anywhere; }
    .collectiva-dashboard-code button { color: #5b4b9a; font-weight: 800; text-decoration: underline; }
    .collectiva-dashboard-progress-label { display: flex; justify-content: space-between; font-size: .8rem; }
    .collectiva-dashboard progress { width: 100%; height: .45rem; accent-color: #5b4b9a; }
    .collectiva-dashboard-note { border-left: 3px solid #fbb83b; padding: .35rem .65rem; background: #fff8e9; font-size: .8rem; line-height: 1.5; }
    .collectiva-dashboard-card-link { display: flex; justify-content: center; align-items: center; gap: .7rem; width: 100%; margin-top: auto; padding: .5rem .7rem; border-radius: .55rem; background: var(--db-soft); color: #4b2a9a; font-size: .85rem; font-weight: 800; text-align: center; }
    .collectiva-dashboard-card-link:hover, .collectiva-dashboard-quick a:hover { background: #ded3f8; }
    .collectiva-dashboard-card-link span { font-size: 1.15rem; line-height: 1; }
    .collectiva-dashboard-agenda > p { display: flex; align-items: center; gap: .45rem; color: var(--db-muted); }
    .collectiva-dashboard-agenda > p svg { width: 1.1rem; height: 1.1rem; flex: none; }
    .collectiva-dashboard-journey { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .4rem; margin: .25rem 0; text-align: center; }
    .collectiva-dashboard-journey li { display: grid; justify-items: center; align-content: start; gap: .25rem; font-size: .8rem; }
    .collectiva-dashboard-journey-dot { display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 50%; background: #e6e1f5; color: #5b4b9a; font-weight: 800; }
    .collectiva-dashboard-journey li.is-done .collectiva-dashboard-journey-dot { background: #399a6d; color: #fff; }
    .collectiva-dashboard-journey li.is-rejected .collectiva-dashboard-journey-dot { background: #bd3b45; }
    .collectiva-dashboard-journey small { color: var(--db-muted); font-size: .72rem; }
    .collectiva-dashboard-announcements { gap: 0; }
    .collectiva-dashboard-announcements > a { display: flex; align-items: center; gap: .65rem; padding: .5rem 0; border-bottom: 1px solid var(--db-line); }
    .collectiva-dashboard-announcements > a:last-child { border-bottom: 0; }
    .collectiva-dashboard-announcements > a > svg { width: 1.35rem; height: 1.35rem; flex: none; color: #7046c3; }
    .collectiva-dashboard-announcements > a > span:nth-child(2) { display: grid; gap: .1rem; flex: 1; }
    .collectiva-dashboard-announcements strong { font-size: .85rem; line-height: 1.3; }
    .collectiva-dashboard-announcements small { color: var(--db-muted); font-size: .74rem; }
    .collectiva-dashboard-quick { display: grid; gap: .75rem; }
    .collectiva-dashboard-quick h2 { font-size: 1.1rem; font-weight: 800; }
    .collectiva-dashboard-quick nav { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .8rem; }
    .collectiva-dashboard-quick a { display: flex; align-items: center; gap: .65rem; padding: .85rem 1rem; border: 1px solid var(--db-line); border-radius: .9rem; background: #f2eefc; font-size: .82rem; font-weight: 800; line-height: 1.3; }
    .collectiva-dashboard-quick svg { width: 1.5rem; height: 1.5rem; flex: none; color: #7953c8; }
    .dark .collectiva-dashboard { --db-ink: #f5f3fb; --db-muted: #bbb5d1; --db-line: #49405f; --db-surface: #222231; --db-soft: #33284e; }
    .dark .collectiva-dashboard-card h2 { color: #e6e1f5; }
    .dark .collectiva-dashboard-card h2 > a, .dark .collectiva-dashboard-code button, .dark .collectiva-dashboard-card-link { color: #d7baff; }
    .dark .collectiva-dashboard-note { background: #3d3328; }
    .dark .collectiva-dashboard-quick a { background: #2a2439; }
    .dark .collectiva-dashboard-card-link:hover, .dark .collectiva-dashboard-quick a:hover { background: #453367; }
    @media (max-width: 1050px) { .collectiva-dashboard-quick nav { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 760px) { .collectiva-dashboard-grid { grid-template-columns: 1fr; } .collectiva-dashboard-hero img { right: -8%; width: 52%; } }
    @media (max-width: 560px) { .collectiva-dashboard-hero { min-height: 10rem; } .collectiva-dashboard-hero-copy { padding: 1.2rem; } .collectiva-dashboard-hero-copy strong { font-size: 1.45rem; } .collectiva-dashboard-hero img { right: -16%; width: 65%; opacity: .75; } .collectiva-dashboard-quick nav { grid-template-columns: repeat(2, minmax(0, 1fr)); } .collectiva-dashboard-registration-top { flex-wrap: wrap; } }
    @media (max-width: 390px) { .collectiva-dashboard-journey { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; } .collectiva-dashboard-quick nav { grid-template-columns: 1fr; } }
</style>
