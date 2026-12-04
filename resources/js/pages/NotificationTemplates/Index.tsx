import CrudTable from '@components/CrudTable';
import PageTemplate from '@components/PageTemplate';
import { Input } from '@components/UserInterface/Input';
import Pagination from '@components/UserInterface/Pagination';
import { Tabs, TabsList, TabsTrigger } from '@components/UserInterface/Tabs';
import { Head, router } from '@inertiajs/react';
import { route } from '@utils/Routes';
import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

interface NotificationTemplate {
    id: number;
    name: string;
    type: string;
    created_at: string;
    notification_template_langs: Array<{
        lang: string;
        title: string;
        content: string;
    }>;
}

interface Props {
    templates: {
        data: NotificationTemplate[];
        from: number;
        to: number;
        total: number;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
    };
    filters: {
        search?: string;
        sort_field?: string;
        sort_direction?: string;
        per_page?: number;
        type?: string;
    };
}

export default function NotificationTemplatesIndex({ templates, filters: pageFilters }: Props) {
    const { t: translate } = useTranslation();
    const [searchTerm, setSearchTerm] = useState(pageFilters.search || '');
    const [activeType, setActiveType] = useState(pageFilters.type || 'slack');

    const formRef = useRef<HTMLFormElement>(null);
    const isInitialMount = useRef(true);

    useEffect(() => {
        if (isInitialMount.current) {
            isInitialMount.current = false;
            return;
        }
        const timer = setTimeout(() => formRef.current?.requestSubmit(), 500);
        return () => {
            clearTimeout(timer);
        };
    }, [searchTerm]);

    const handleSearch = (e: React.SyntheticEvent<HTMLFormElement>) => {
        e.preventDefault();
        applyFilters();
    };

    const applyFilters = () => {
        router.get(
            route('notification-templates.index'),
            {
                page: 1,
                search: searchTerm || undefined,
                type: activeType,
                ...(pageFilters.sort_field && {
                    sort_field: pageFilters.sort_field,
                    sort_direction: pageFilters.sort_direction,
                }),
                ...(pageFilters.per_page && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleTypeChange = (type: string) => {
        setActiveType(type);
        router.get(
            route('notification-templates.index'),
            {
                page: 1,
                search: searchTerm || undefined,
                type,
                ...(pageFilters.sort_field && {
                    sort_field: pageFilters.sort_field,
                    sort_direction: pageFilters.sort_direction,
                }),
                ...(pageFilters.per_page && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleSort = (field: string) => {
        const direction = pageFilters.sort_field === field ? (pageFilters.sort_direction === 'asc' ? 'desc' : 'asc') : 'asc';
        router.get(
            route('notification-templates.index'),
            {
                sort_field: field,
                sort_direction: direction,
                page: 1,
                search: searchTerm || undefined,
                type: activeType,
                ...(pageFilters.per_page && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const breadcrumbs = [
        {
            title: translate('Dashboard'),
            href: route('dashboard.index'),
        },
        { title: translate('Notification templates') },
    ];

    const columns = [{ key: 'name', label: translate('Name'), sortable: true }];

    const actions = [{ label: translate('View'), icon: 'Eye', action: 'view', className: 'text-blue-500' }];

    return (
        <PageTemplate
            title={translate('Notification templates')}
            description={translate('Manage your notification templates.')}
            url={route('notification-templates.index')}
            breadcrumbs={breadcrumbs}
        >
            <Head title={translate('Notification templates')} />

            <div className="mb-4 rounded-lg border bg-white shadow dark:bg-gray-900">
                <div className="w-full p-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <form ref={formRef} onSubmit={handleSearch}>
                            <div className="relative w-64">
                                <Search className="text-foreground/75 absolute top-2 left-2.5 h-4 w-4" />
                                <Input
                                    value={searchTerm}
                                    onChange={(e) => {
                                        setSearchTerm(e.target.value);
                                    }}
                                    className="h-8 w-full px-9"
                                />
                                {searchTerm && (
                                    <X
                                        className="text-foreground/75 absolute top-2 right-2.5 h-4 w-4 cursor-pointer"
                                        onClick={() => {
                                            setSearchTerm('');
                                        }}
                                    />
                                )}
                            </div>
                        </form>

                        <div className="mr-2 rounded-md border p-0.5">
                            <Tabs value={activeType} onValueChange={handleTypeChange}>
                                <TabsList className="grid w-fit grid-cols-2">
                                    <TabsTrigger
                                        value="slack"
                                        className="data-[state=active]:bg-primary data-[state=active]:text-primary-foreground cursor-pointer"
                                    >
                                        Slack
                                    </TabsTrigger>
                                    <TabsTrigger
                                        value="twilio"
                                        className="data-[state=active]:bg-primary data-[state=active]:text-primary-foreground cursor-pointer"
                                    >
                                        Twilio
                                    </TabsTrigger>
                                </TabsList>
                            </Tabs>
                        </div>
                    </div>
                </div>
            </div>

            <div className="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-900">
                <CrudTable
                    columns={columns}
                    actions={actions}
                    data={templates?.data || []}
                    from={templates?.from || 1}
                    onAction={(action, item) => {
                        if (action === 'view') router.get(route('notification-templates.show', item.id));
                    }}
                    sortField={pageFilters.sort_field}
                    sortDirection={pageFilters.sort_direction as 'asc' | 'desc'}
                    onSort={handleSort}
                    permissions={[]}
                    entityPermissions={{ view: '', edit: '', delete: '' }}
                />

                <Pagination
                    from={templates?.from || 0}
                    to={templates?.to || 0}
                    total={templates?.total || 0}
                    links={templates?.links}
                    entityName={translate('Templates')}
                    currentPerPage={pageFilters.per_page?.toString() || '10'}
                    onPerPageChange={(value) => {
                        router.get(
                            route('notification-templates.index'),
                            {
                                page: 1,
                                ...(parseInt(value) !== 10 && { per_page: parseInt(value) }),
                                search: searchTerm || undefined,
                                type: activeType,
                                sort_field: pageFilters.sort_field || undefined,
                                sort_direction: pageFilters.sort_direction || undefined,
                            },
                            { preserveState: true, preserveScroll: true },
                        );
                    }}
                    onPageChange={(url) => {
                        router.get(url, {}, { preserveState: true, preserveScroll: true });
                    }}
                />
            </div>
        </PageTemplate>
    );
}
