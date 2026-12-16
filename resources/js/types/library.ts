export type PaginatorLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginator<T> = {
    data: T[];
    links: PaginatorLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

export type Category = {
    id: number;
    name: string;
    slug?: string;
    description?: string | null;
    books_count?: number;
};

export type Book = {
    id: number;
    category_id: number | null;
    title: string;
    isbn: string;
    author: string;
    publisher: string | null;
    publication_year: number | null;
    description: string | null;
    cover_image: string | null;
    cover_url: string | null;
    category?: Category | null;
    copies_count?: number;
    available_copies_count?: number;
    borrowed_copies_count?: number;
    borrow_count?: number;
    reviews_count?: number;
    reviews_avg_rating?: number | string | null;
};

export type BookReview = {
    id: number;
    rating: number;
    body: string;
    created_at: string;
    user: { id: number; name: string };
};

export type BookCopy = {
    id: number;
    book_id: number;
    copy_code: string;
    shelf_location: string | null;
    condition: string;
    status: string;
    notes: string | null;
};

export type BorrowerSummary = {
    id: number;
    name: string;
    email: string;
    role: string;
    membership_code: string | null;
    phone: string | null;
    address: string | null;
    is_active: boolean;
    created_at: string;
    active_loans_count?: number;
    total_loans_count?: number;
    unpaid_total?: string | number | null;
};

export type Borrowing = {
    id: number;
    status: string;
    status_label: string;
    requested_at: string;
    borrowed_at: string | null;
    due_date: string | null;
    returned_at: string | null;
    rejection_reason: string | null;
    renewal_count: number;
    renewal_requested: boolean;
    is_overdue: boolean;
    days_late: number;
    can_renew?: boolean;
    days_remaining?: number;
    user?: BorrowerSummary;
    book: Book;
    copy?: BookCopy | null;
    fine?: Fine | null;
};

export type Reservation = {
    id: number;
    status: string;
    status_label: string;
    requested_at: string;
    ready_at: string | null;
    expires_at: string | null;
    position: number | null;
    user?: BorrowerSummary;
    book: Book;
};

export type Fine = {
    id: number;
    amount: string;
    days_late: number;
    status: string;
    assessed_at: string;
    paid_at: string | null;
    user?: BorrowerSummary;
    transaction?: { book?: Book } | null;
};

export type Activity = {
    id: number;
    action: string;
    description: string;
    created_at: string;
    user?: { id: number; name: string } | null;
};

export type ChartPoint = {
    label: string;
    borrowed: number;
    returned: number;
};

export type LibrarySettings = {
    borrowing_limit: number;
    borrowing_period_days: number;
    max_renewals: number;
    fine_per_day: string;
    grace_period_days: number;
};

export type AppNotification = {
    id: string;
    type: string;
    read_at: string | null;
    created_at: string;
    data: {
        type: string;
        title: string;
        message: string;
        url: string | null;
    };
};
