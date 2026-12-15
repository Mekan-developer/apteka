/** A drug of the analytics catalogue: one or more positions the matching decisions merged. */
export type CatalogueDrug = {
    /** Stable while the price sheets keep their spellings, e.g. «D-1a2b3c4d». */
    id: string;
    name: string;
    drug_name: string;
    dosage_form_label: string | null;
    dose_label: string | null;
    pack_count: number | null;
    positions_count: number;
    spellings_count: number;
    /** Opens the drug on the search tab. */
    search: { q: string; position: string };
};

export type PaginatedRows<T> = {
    data: T[];
    links: { prev: string | null; next: string | null };
    meta: { current_page: number; last_page: number; total: number };
};

export type MarketMode =
    | 'gone'
    | 'reduced'
    | 'shortage'
    | 'priceup'
    | 'pricedown'
    | 'new'
    | 'expanded'
    | 'returned'
    | 'import'
    | 'all';

export type MarketFilters = {
    mode: MarketMode;
    from: number | null;
    to: number | null;
    metric: 'min' | 'med' | 'avg' | 'max';
    sort: 'auto' | 'pct' | 'abs' | 'sources' | 'share' | 'name';
    min_sources: number;
    common: boolean;
    paired: boolean;
    own: 'all' | 'yes' | 'no';
    q: string;
};

export type MarketRow = {
    drug: CatalogueDrug;
    /** In the order of the dates. */
    sources: number[];
    sources_change: number;
    sources_change_percent: number | null;
    prices: (number | null)[];
    price_change: number | null;
    price_change_percent: number | null;
    lost: { pharmacy: string; price: number | null; has_upload: boolean }[];
    current: { pharmacy: string; price: number | null }[];
    own_prices: (number | null)[];
};

export type TrendDirection = 'all' | 'up' | 'down' | 'gone' | 'new';

export type TrendFilters = {
    q: string;
    direction: TrendDirection;
    min_sources: number;
    common: boolean;
};

export type TrendRow = {
    drug: CatalogueDrug;
    sources: number[];
    /** Between each two neighbouring dates. */
    changes: number[];
    net_change: number;
    net_change_percent: number | null;
    lowest_prices: (number | null)[];
};

export type AssortmentChange =
    | 'new'
    | 'gone'
    | 'price'
    | 'same'
    | 'unknown'
    | 'single';

export type AssortmentFilter = 'all' | 'changed' | AssortmentChange | 'own';

export type AssortmentRow = {
    drug: CatalogueDrug;
    change: AssortmentChange;
    supplier_before: number | null;
    supplier_now: number | null;
    own_before: number | null;
    own_now: number | null;
    difference: number | null;
};

export type AssortmentReport = {
    pharmacy_name: string;
    before_upload_id: number | null;
    now_upload_id: number;
    comparable: boolean;
    counts: {
        total: number;
        new: number;
        gone: number;
        price: number;
        own: number;
    };
};

export type DictionaryEntry = {
    drug: CatalogueDrug;
    /** Position keys: «base|form|dose|pack». */
    positions: string[];
    spellings: string[];
    sources_now: number;
};

export type MatchSide = {
    drug: CatalogueDrug;
    spellings: string[];
    sources: string[];
    sources_count: number;
};

export type MatchCandidate = {
    position_a: string;
    position_b: string;
    score: number;
    a: MatchSide;
    b: MatchSide;
};

export type MatchDecisionType = 'merge' | 'reject';

export type MatchDecision = {
    id: number;
    type: MatchDecisionType;
    type_label: string;
    position_a: string;
    position_b: string;
    name_a: string | null;
    name_b: string | null;
    user?: string | null;
    created_at: string | null;
};

export type AuditSheet = {
    id: number;
    upload_id: number;
    sheet_name: string;
    status: 'processing' | 'parsed' | 'needs_review' | 'skipped' | 'failed';
    header_row: number | null;
    name_column: string | null;
    price_column: string | null;
    discounted_price_column: string | null;
    rows_parsed: number;
    error: string | null;
};

export type BulkStatus = 'found' | 'review' | 'missing';

export type BulkMatch = {
    name: string;
    status: BulkStatus;
    reason: 'dictionary' | 'manual' | 'no_price' | 'choose' | 'not_found';
    drug: CatalogueDrug | null;
    best: {
        price: string;
        pharmacy: string | null;
        raw_name: string;
        manufacturer: string | null;
        source_row: number | null;
    } | null;
    own_price: number | null;
    sources_with_price: number;
    candidates: { drug: CatalogueDrug; lowest_price: number | null }[];
};
