import CrudTable from '@components/CrudTable';
import PageTemplate from '@components/PageTemplate';
import Pagination from '@components/UserInterface/Pagination';
import SearchAndFilterBar from '@components/UserInterface/SearchAndFilterBar';
import { Head, router, usePage } from '@inertiajs/react';
import { route } from '@utils/Routes';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

export default function EmailTemplatesIndex() {
    const { t: translate } = useTranslation();
    const { templates, filters: pageFilters = {} } = usePage().props;

    const [searchTerm, setSearchTerm] = useState(pageFilters.search || '');

    const [pageInitialState, setPageInitialState] = useState(true);

    useEffect(() => {
        if (!pageInitialState) applyFilters();
        setPageInitialState(false);
    }, [searchTerm]);

    const handleSearch = (e: React.SyntheticEvent<HTMLFormElement>) => {
        e.preventDefault();
        applyFilters();
    };

    const applyFilters = () => {
        router.get(
            route('email-templates.index'),
            {
                page: 1,
                search: searchTerm || undefined,
                ...(pageFilters.per_page && pageFilters.per_page !== 10 && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleSort = (field: string) => {
        const direction = pageFilters.sort_field === field && pageFilters.sort_direction === 'desc' ? 'asc' : 'desc';

        router.get(
            route('email-templates.index'),
            {
                sort_field: field,
                sort_direction: direction,
                page: 1,
                search: searchTerm || undefined,
                ...(pageFilters.per_page && pageFilters.per_page !== 10 && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleAction = (action: string, item: any) => {
        if (action === 'view') {
            router.get(route('email-templates.show', item.id));
        }
    };

    const handleResetFilters = () => {
        setSearchTerm('');
        setShowFilters(false);
        router.get(route('email-templates.index'), { page: 1 }, { preserveState: true, preserveScroll: true });
    };

    const breadcrumbs = [
        {
            title: translate('Dashboard'),
            href: route('dashboard.index'),
        },
        { title: translate('Email templates') },
    ];

    const columns = [
        {
            key: 'name',
            label: translate('Name'),
            sortable: true,
        },
    ];

    const actions = [
        {
            label: translate('View'),
            icon: 'Eye',
            action: 'view',
            className: 'text-blue-500',
        },
    ];

    return (
        <PageTemplate
            title={translate('Email templates')}
            description={translate('Manage your email templates.')}
            url={route('email-templates.index')}
            breadcrumbs={breadcrumbs}
        >
            <Head title="Email Templates" />

            {/* Search section */}
            <div className="mb-4 rounded-lg border bg-white shadow dark:bg-gray-900">
                <SearchAndFilterBar
                    searchTerm={searchTerm}
                    onSearchChange={setSearchTerm}
                    onSearch={handleSearch}
                    filters={[]}

                    hasActiveFilters={() => searchTerm !== ''}
                    activeFilterCount={() => (searchTerm ? 1 : 0)}
                    onResetFilters={handleResetFilters}
                />
            </div>

            {/* Content section */}
            <div className="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-900">
                <CrudTable
                    columns={columns}
                    actions={actions}
                    data={templates?.data || []}
                    from={templates?.from || 1}
                    onAction={handleAction}
                    sortField={pageFilters.sort_field}
                    sortDirection={pageFilters.sort_direction}
                    onSort={handleSort}
                    permissions={[]}
                    entityPermissions={{
                        view: '',
                        create: '',
                        edit: '',
                        delete: '',
                    }}
                />

                {/* Pagination section */}
                <Pagination
                    from={templates?.from || 0}
                    to={templates?.to || 0}
                    total={templates?.total || 0}
                    links={templates?.links}
                    entityName={translate('Templates')}
                    onPageChange={(url) => {
                        router.get(url);
                    }}
                    currentPerPage={pageFilters.per_page?.toString() || '10'}
                    onPerPageChange={(value) => {
                        router.get(
                            route('email-templates.index'),
                            {
                                page: 1,
                                search: searchTerm || undefined,
                                ...(parseInt(value) !== 10 && { per_page: parseInt(value) }),
                            },
                            { preserveState: true, preserveScroll: true },
                        );
                    }}
                />
            </div>
        </PageTemplate>
    );
}
