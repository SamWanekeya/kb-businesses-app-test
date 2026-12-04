import CrudDeleteModal from '@components/CrudDeleteModal';
import CrudFormModal from '@components/CrudFormModal';
import CrudTable from '@components/CrudTable';
import { toast } from '@components/CustomToast';
import PageTemplate from '@components/PageTemplate';
import { Avatar, AvatarFallback, AvatarImage } from '@components/UserInterface/Avatar';
import Pagination from '@components/UserInterface/Pagination';
import SearchAndFilterBar from '@components/UserInterface/SearchAndFilterBar';
import useInitials from '@hooks/useInitials';
import { Link, router, usePage } from '@inertiajs/react';
import { useHasPermission } from '@utils/Permissions';
import { route } from '@utils/Routes';
import { FileDown, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

export default function SalesOrders() {
    const { t: translate } = useTranslation();
    const getInitials = useInitials();
    const { auth, salesOrders, allAccounts, allUsers = [], filters: pageFilters = {}, publicUrlBase, encryptedSalesOrderIds } = usePage().props;

    const permissions = auth?.permissions || [];

    const [searchTerm, setSearchTerm] = useState(pageFilters.search || '');
    const [selectedStatus, setSelectedStatus] = useState(pageFilters.status || 'all');
    const [selectedAccount, setSelectedAccount] = useState(pageFilters.account_id || 'all');
    const [selectedAssignee, setSelectedAssignee] = useState(pageFilters.assigned_to || 'all');
    const [isDeleteModalOpen, setIsDeleteModalOpen] = useState(false);
    const [isStatusModalOpen, setIsStatusModalOpen] = useState(false);
    const [currentItem, setCurrentItem] = useState<any>(null);

    const hasActiveFilters = () => {
        return searchTerm !== '' || selectedStatus !== 'all' || selectedAccount !== 'all' || selectedAssignee !== 'all';
    };

    const activeFilterCount = () => {
        return (searchTerm ? 1 : 0) + (selectedStatus !== 'all' ? 1 : 0) + (selectedAccount !== 'all' ? 1 : 0) + (selectedAssignee !== 'all' ? 1 : 0);
    };

    const handleSearch = (e: React.SyntheticEvent<HTMLFormElement>) => {
        e.preventDefault();
        applyFilters();
    };

    const applyFilters = () => {
        router.get(
            route('sales-orders.index'),
            {
                page: 1,
                search: searchTerm || undefined,
                status: selectedStatus !== 'all' ? selectedStatus : undefined,
                account_id: selectedAccount !== 'all' ? selectedAccount : undefined,
                assigned_to: selectedAssignee !== 'all' ? selectedAssignee : undefined,
                sort_field: pageFilters.sort_field || undefined,
                sort_direction: pageFilters.sort_direction || undefined,
                ...(parseInt(pageFilters.per_page) !== 10 && pageFilters.per_page && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleSort = (field: string) => {
        const direction = pageFilters.sort_field === field && pageFilters.sort_direction === 'asc' ? 'desc' : 'asc';
        router.get(
            route('sales-orders.index'),
            {
                page: 1,
                search: searchTerm || undefined,
                status: selectedStatus !== 'all' ? selectedStatus : undefined,
                account_id: selectedAccount !== 'all' ? selectedAccount : undefined,
                assigned_to: selectedAssignee !== 'all' ? selectedAssignee : undefined,
                sort_field: field,
                sort_direction: direction,
                ...(parseInt(pageFilters.per_page) !== 10 && pageFilters.per_page && { per_page: pageFilters.per_page }),
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleAction = (action: string, item: any) => {
        setCurrentItem(item);

        switch (action) {
            case 'view':
                router.get(route('sales-orders.show', item.id));
                break;
            case 'edit':
                router.visit(route('sales-orders.edit', item.id));
                break;
            case 'delete':
                setIsDeleteModalOpen(true);
                break;
            case 'toggle-status':
                setIsStatusModalOpen(true);
                break;
            case 'copy-link':
                handleCopySalesOrderLink(item);
                break;
        }
    };

    const handleDeleteConfirm = () => {
        const toastId = toast.loading(translate('Deleting sale order...'));

        router.delete(route('sales-orders.destroy', currentItem.id), {
            onSuccess: () => {
                setIsDeleteModalOpen(false);
                toast.dismiss(toastId);
            },
            onError: (errors) => {
                toast.dismiss(toastId);
                Object.values(errors).forEach((message) => toast.error(translate(message)));
            },
        });
    };

    const handleStatusChange = (formData: any) => {
        const toastId = toast.loading(translate('Updating status...'));
        router.put(route('sales-orders.toggle-status', currentItem.id), formData, {
            onSuccess: () => {
                toast.dismiss(toastId);
                setIsStatusModalOpen(false);
            },
            onError: (errors) => {
                toast.dismiss(toastId);
                Object.values(errors).forEach((message) => toast.error(translate(message)));
            },
        });
    };

    const handleCopySalesOrderLink = (salesOrder: any) => {
        const baseUrl = publicUrlBase?.endsWith('/') ? publicUrlBase.slice(0, -1) : publicUrlBase;
        const encryptedId = encryptedSalesOrderIds[salesOrder.id];
        const salesOrderUrl = `${baseUrl}/sales-orders/public/${encryptedId}`;
        navigator.clipboard
            .writeText(salesOrderUrl)
            .then(() => {
                toast.success(translate('Sales order link copied to clipboard!'));
            })
            .catch(() => {
                toast.error(translate('Failed to copy sales order link'));
            });
    };

    const pageInitialState = useState(true);
    useEffect(() => {
        if (pageInitialState[0]) {
            pageInitialState[1](false);
            return;
        }
        applyFilters();
    }, [searchTerm, selectedStatus, selectedAccount, selectedAssignee]);

    const handleResetFilters = () => {
        setSearchTerm('');
        setSelectedStatus('all');
        setSelectedAccount('all');
        setSelectedAssignee('all');
        router.get(route('sales-orders.index'));
    };

    const pageActions = [];

    // Add export button
    if (useHasPermission('export-sales-orders')) {
        pageActions.push({
            label: translate('Export'),
            icon: <FileDown className="mr-0 h-4 w-4 min-[450px]:mr-2" />,
            variant: 'outline',
            className: 'h-8 w-8 min-[450px]:h-9 min-[450px]:w-auto px-0 min-[450px]:px-4',
            labelClassName: 'hidden min-[450px]:inline',
            tooltip: translate('Export'),
            tooltipClassName: 'min-[450px]:hidden',
            onClick: () => {
                window.location.href = route('sales-orders.export');
            },
        });
    }

    if (useHasPermission('create-sales-orders')) {
        pageActions.push({
            label: translate('Add sales order'),
            icon: <Plus className="mr-0 h-4 w-4 min-[450px]:mr-2" />,
            variant: 'default',
            onClick: () => {
                router.visit(route('sales-orders.create'));
            },
            className: 'h-8 w-8 min-[450px]:h-9 min-[450px]:w-auto px-0 min-[450px]:px-4',
            labelClassName: 'hidden min-[450px]:inline',
            tooltip: translate('Add sales order'),
            tooltipClassName: 'min-[450px]:hidden',
        });
    }

    const breadcrumbs = [
        {
            title: translate('Dashboard'),
            href: route('dashboard.index'),
        },
        { title: translate('Sales orders') },
    ];

    const columns = [
        {
            key: 'order_number',
            label: translate('Order number'),
            sortable: true,
            className: 'whitespace-nowrap',
            render: (value: string, item: any) => (
                <Link
                    href={route('sales-orders.show', item.id)}
                    className="inline-flex cursor-pointer items-center rounded-md border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs whitespace-nowrap text-blue-700 transition-colors duration-200 hover:border-blue-400 hover:bg-blue-100"
                    style={{ color: '#1d4ed8' }}
                    onMouseEnter={(e) => (e.currentTarget.style.color = '#1d4ed8')}
                    onMouseLeave={(e) => (e.currentTarget.style.color = '#1d4ed8')}
                >
                    {value}
                </Link>
            ),
        },
        {
            key: 'name',
            label: translate('Name'),
            sortable: true,
            render: (value: string) => <span className="font-medium whitespace-nowrap">{value || '-'}</span>,
        },
        {
            key: 'assigned_user',
            label: translate('Assigned to'),
            className: 'whitespace-nowrap',
            render: (value: any) =>
                value ? (
                    <div className="flex items-center gap-2">
                        <Avatar className="h-8 w-8 flex-shrink-0">
                            <AvatarImage src={value.avatar} alt={value.name} />
                            <AvatarFallback className="text-xs">{getInitials(value.name)}</AvatarFallback>
                        </Avatar>
                        <div>
                            <div className="font-medium whitespace-nowrap">{value.name}</div>
                            <div className="text-foreground/75 text-sm whitespace-nowrap">{value.email}</div>
                        </div>
                    </div>
                ) : (
                    <span className="whitespace-nowrap">{translate('Unassigned')}</span>
                ),
        },
        {
            key: 'order_date',
            label: translate('Order date'),
            sortable: true,
            className: 'whitespace-nowrap',
            type: 'date',
        },
        {
            key: 'total_amount',
            label: translate('Total amount'),
            className: 'whitespace-nowrap',
            render: (value: any) => (
                <span className="font-mono whitespace-nowrap">
                    {window.kbSettings.formatCurrency(Number(value || 0)) || `$${Number(value || 0).toFixed(2)}`}
                </span>
            ),
        },
        {
            key: 'status',
            label: translate('Status'),
            className: 'whitespace-nowrap',
            render: (value: string) => {
                const statusColors = {
                    draft: 'bg-gray-50 text-gray-700 ring-gray-600/20',
                    confirmed: 'bg-blue-50 text-blue-700 ring-blue-600/20',
                    processing: 'bg-yellow-50 text-yellow-700 ring-yellow-600/20',
                    shipped: 'bg-purple-50 text-purple-700 ring-purple-600/20',
                    delivered: 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-600/20',
                    cancelled: 'bg-red-50 text-red-700 ring-red-600/20',
                };
                return (
                    <span
                        className={`inline-flex items-center rounded-md px-2 py-1 text-xs whitespace-nowrap ring-1 ring-inset ${statusColors[value as keyof typeof statusColors] || statusColors.draft}`}
                    >
                        {translate(value.charAt(0).toUpperCase() + value.slice(1))}
                    </span>
                );
            },
        },
        // {
        //     key: 'created_at',
        //     label: translate('Created at'),
        //     sortable: true,
        //     className: 'whitespace-nowrap',
        //     type: 'date'
        // }
    ];

    const actions = [
        {
            label: translate('Copy sales order link'),
            icon: 'Copy',
            action: 'copy-link',
            className: 'text-purple-500',
        },
        {
            label: translate('Change status'),
            icon: 'RefreshCw',
            action: 'toggle-status',
            className: 'text-amber-500',
            requiredPermission: 'toggle-status-sales-orders',
        },
        {
            label: translate('View'),
            icon: 'Eye',
            action: 'view',
            className: 'text-blue-500',
            requiredPermission: 'view-sales-orders',
        },
        {
            label: translate('Edit'),
            icon: 'Edit',
            action: 'edit',
            className: 'text-amber-500',
            requiredPermission: 'edit-sales-orders',
        },
        {
            label: translate('Delete'),
            icon: 'Trash2',
            action: 'delete',
            className: 'text-red-500',
            requiredPermission: 'delete-sales-orders',
        },
    ];

    const statusOptions = [
        { value: 'all', label: translate('All statuses') },
        { value: 'draft', label: translate('Draft') },
        { value: 'confirmed', label: translate('Confirmed') },
        { value: 'processing', label: translate('Processing') },
        { value: 'shipped', label: translate('Shipped') },
        { value: 'delivered', label: translate('Delivered') },
        { value: 'cancelled', label: translate('Cancelled') },
    ];

    const accountOptions = [
        { value: 'all', label: translate('All accounts') },
        ...allAccounts.map((account: any) => ({ value: account.id.toString(), label: account.name })),
    ];

    const assigneeOptions = [
        { value: 'all', label: translate('All users') },
        { value: 'unassigned', label: translate('Unassigned') },
        ...allUsers.map((user: any) => ({ value: user.id.toString(), label: user.name })),
    ];

    return (
        <PageTemplate
            title={translate('Sales orders')}
            description={translate('Manage your sales orders.')}
            url="/sales-orders"
            actions={pageActions}
            breadcrumbs={breadcrumbs}
        >
            <div className="mb-4 rounded-lg border bg-white shadow dark:bg-gray-900">
                <SearchAndFilterBar
                    searchTerm={searchTerm}
                    onSearchChange={setSearchTerm}
                    onSearch={handleSearch}
                    filters={[
                        {
                            name: 'status',
                            label: translate('Status'),
                            type: 'select',
                            value: selectedStatus,
                            onChange: setSelectedStatus,
                            options: statusOptions,
                        },
                        {
                            name: 'account_id',
                            label: translate('Account'),
                            type: 'select',
                            searchable: true,
                            value: selectedAccount,
                            onChange: setSelectedAccount,
                            options: accountOptions,
                        },
                        {
                            name: 'assigned_to',
                            label: translate('Assigned to'),
                            type: 'select',
                            searchable: true,
                            value: selectedAssignee,
                            onChange: setSelectedAssignee,
                            options: assigneeOptions,
                        },
                    ]}
                    hasActiveFilters={hasActiveFilters}
                    activeFilterCount={activeFilterCount}
                    onResetFilters={handleResetFilters}
                />
            </div>

            <div className="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-900">
                <div className="overflow-x-auto">
                    <CrudTable
                        columns={columns}
                        actions={actions}
                        data={salesOrders?.data || []}
                        from={salesOrders?.from || 1}
                        onAction={handleAction}
                        sortField={pageFilters.sort_field}
                        sortDirection={pageFilters.sort_direction}
                        onSort={handleSort}
                        permissions={permissions}
                        entityPermissions={{
                            view: 'view-sales-orders',
                            create: 'create-sales-orders',
                            edit: 'edit-sales-orders',
                            delete: 'delete-sales-orders',
                        }}
                    />
                </div>

                <Pagination
                    from={salesOrders?.from || 0}
                    to={salesOrders?.to || 0}
                    total={salesOrders?.total || 0}
                    links={salesOrders?.links}
                    entityName={translate('Sales orders')}
                    onPageChange={(url) => {
                        router.get(url);
                    }}
                    currentPerPage={pageFilters.per_page?.toString() || '10'}
                    onPerPageChange={(value) => {
                        router.get(
                            route('sales-orders.index'),
                            {
                                page: 1,
                                search: searchTerm || undefined,
                                status: selectedStatus !== 'all' ? selectedStatus : undefined,
                                account_id: selectedAccount !== 'all' ? selectedAccount : undefined,
                                assigned_to: selectedAssignee !== 'all' ? selectedAssignee : undefined,
                                sort_field: pageFilters.sort_field || undefined,
                                sort_direction: pageFilters.sort_direction || undefined,
                                ...(parseInt(value) !== 10 && { per_page: parseInt(value) }),
                            },
                            { preserveState: true, preserveScroll: true },
                        );
                    }}
                />
            </div>

            <CrudFormModal
                isOpen={isStatusModalOpen}
                onClose={() => {
                    setIsStatusModalOpen(false);
                }}
                autoComplete="off"
                onSubmit={handleStatusChange}
                formConfig={{
                    fields: [
                        {
                            name: 'status',
                            label: translate('Status'),
                            type: 'select',
                            required: true,
                            options: [
                                { value: 'draft', label: translate('Draft') },
                                { value: 'confirmed', label: translate('Confirmed') },
                                { value: 'processing', label: translate('Processing') },
                                { value: 'shipped', label: translate('Shipped') },
                                { value: 'delivered', label: translate('Delivered') },
                                { value: 'cancelled', label: translate('Cancelled') },
                            ],
                        },
                    ],
                    modalSize: 'sm',
                }}
                initialData={currentItem ? { status: currentItem.status } : null}
                title={translate('Change sales order status')}
                mode="edit"
            />

            <CrudDeleteModal
                isOpen={isDeleteModalOpen}
                onClose={() => {
                    setIsDeleteModalOpen(false);
                }}
                onConfirm={handleDeleteConfirm}
                itemName={currentItem?.name || ''}
                entityName={translate('Sales order')}
            />
        </PageTemplate>
    );
}
