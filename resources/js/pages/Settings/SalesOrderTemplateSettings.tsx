import { useForm, usePage } from '@inertiajs/react';
import { Check, FileText, ImageIcon, Palette, QrCode, RefreshCw } from 'lucide-react';
import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@components/CustomToast';
import IframePortal from '@components/IframePortal';
import MediaPicker from '@components/MediaPicker';
import SettingsSection from '@components/SettingsSection';
import { Button } from '@components/UserInterface/Button';
import { Label } from '@components/UserInterface/Label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@components/UserInterface/Select';
import { Switch } from '@components/UserInterface/Switch';

import Template1 from '@pages/SalesOrders/Templates/Template1';
import Template10 from '@pages/SalesOrders/Templates/Template10';
import Template2 from '@pages/SalesOrders/Templates/Template2';
import Template3 from '@pages/SalesOrders/Templates/Template3';
import Template4 from '@pages/SalesOrders/Templates/Template4';
import Template5 from '@pages/SalesOrders/Templates/Template5';
import Template6 from '@pages/SalesOrders/Templates/Template6';
import Template7 from '@pages/SalesOrders/Templates/Template7';
import Template8 from '@pages/SalesOrders/Templates/Template8';
import Template9 from '@pages/SalesOrders/Templates/Template9';

import kakbimaLogoLight from '@images/logos/kakbima_logo.png';
import { resolveImageUrl } from '@utils/Helpers/Url';
import { route } from '@utils/Routes';

type TemplateKey =
    'template1' | 'template2' | 'template3' | 'template4' | 'template5' | 'template6' | 'template7' | 'template8' | 'template9' | 'template10';

interface SalesOrderTemplateSettingsData {
    sales_order_template: TemplateKey;
    sales_order_color: string;
    sales_order_qr_enabled: boolean;
    sales_order_logo_id: string | number | null;
    sales_order_logo_url: string | null;
}

interface SalesOrderTemplatePageSettings {
    sales_order_template?: string;
    sales_order_color?: string;
    sales_order_qr_enabled?: string | boolean;
    sales_order_logo_id?: string | number | null;
    sales_order_logo?: string | null;
    logo_dark?: string | null;
}

interface SalesOrderMedia {
    id: string | number;
    original_url: string;
}

interface SalesOrderMediaResponse {
    data?: SalesOrderMedia[];
}

interface SalesOrderPreviewData {
    salesOrder: {
        sales_order_id: string;
        sales_order_number: string;
        issue_date: string;
        due_date: string;
        order_date: string;
        delivery_date: string;
        total_tax: number;
        total_discount: number;
        sub_total: number;
        total_amount: number;
        total_quantity: number;
        total_rate: number;
        total_tax_price: number;
        totalDiscount: number;
        creator: {
            name: string;
            email: string;
        };
        billing_contact: {
            name: string;
            email: string;
            phone: string;
        };
        shipping_contact: {
            name: string;
            email: string;
            phone: string;
        };
        billing_address: string;
        billing_city: string;
        billing_state: string;
        billing_postal_code: string;
        billing_country: string;
        shipping_address: string;
        shipping_city: string;
        shipping_state: string;
        shipping_postal_code: string;
        shipping_country: string;
    };
    items: {
        name: string;
        quantity: number;
        price: number;
        discount: number;
        itemTax: {
            name: string;
            rate: string;
            price: string;
        }[];
    }[];
    taxesData: Record<string, number>;
    settings: {
        sales_order_logo: string;
        logo_dark: string;
    };
}

/**
 * Maps supported sales order template identifiers to their components.
 *
 * Keeping this mapping outside the component avoids recreating component
 * references on every render.
 */
const templateComponents = {
    template1: Template1,
    template2: Template2,
    template3: Template3,
    template4: Template4,
    template5: Template5,
    template6: Template6,
    template7: Template7,
    template8: Template8,
    template9: Template9,
    template10: Template10,
} satisfies Record<TemplateKey, React.ComponentType<any>>;

/**
 * Available brand colors for sales order document customization.
 */
const colors = [
    '003580',
    '666666',
    '6676ef',
    'f50102',
    'f9b034',
    'fbdd03',
    'c1d82f',
    '37a4e4',
    '8a7966',
    '6a737b',
    '050f2c',
    '0e3666',
    '3baeff',
    '3368e6',
    'b84592',
    'f64f81',
    'f66c5f',
    'fac168',
    '46de98',
    '40c7d0',
    'be0028',
    '2f9f45',
    '371676',
    '52325d',
    '511378',
    '0f3866',
    '48c0b6',
    '297cc0',
    'ffffff',
    '000000',
] as const;

/**
 * Provides representative sales order data for live template previews.
 *
 * The data is independent of persisted sales order records so that
 * template customization can be previewed without creating or
 * modifying actual business documents.
 */
const mockData: SalesOrderPreviewData = {
    salesOrder: {
        sales_order_id: '00001',
        sales_order_number: 'SO-2026-000001',
        issue_date: new Date().toISOString().split('T')[0],
        due_date: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        order_date: new Date().toISOString().split('T')[0],
        delivery_date: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
        total_tax: 60,
        total_discount: 150,
        sub_total: 300,
        total_amount: 210,
        total_quantity: 3,
        total_rate: 300,
        total_tax_price: 60,
        totalDiscount: 150,
        creator: {
            name: '<Creator Name>',
            email: '<Creator Email>',
        },
        billing_contact: {
            name: '<Billing Contact>',
            email: '<Billing Email>',
            phone: '<Billing Phone>',
        },
        shipping_contact: {
            name: '<Shipping Contact>',
            email: '<Shipping Email>',
            phone: '<Shipping Phone>',
        },
        billing_address: '<Billing Address>',
        billing_city: '<Billing City>',
        billing_state: '<Billing State>',
        billing_postal_code: '<Billing Zip>',
        billing_country: '<Billing Country>',
        shipping_address: '<Shipping Address>',
        shipping_city: '<Shipping City>',
        shipping_state: '<Shipping State>',
        shipping_postal_code: '<Shipping Zip>',
        shipping_country: '<Shipping Country>',
    },
    items: [
        {
            name: 'Item 1',
            quantity: 1,
            price: 100,
            discount: 50,
            itemTax: [{ name: 'Tax 0', rate: '10 %', price: '$10' }],
        },
        {
            name: 'Item 2',
            quantity: 1,
            price: 100,
            discount: 50,
            itemTax: [{ name: 'Tax 1', rate: '10 %', price: '$10' }],
        },
        {
            name: 'Item 3',
            quantity: 1,
            price: 100,
            discount: 50,
            itemTax: [{ name: 'Tax 0', rate: '10 %', price: '$10' }],
        },
    ],
    taxesData: {
        'Tax 0': 30,
        'Tax 1': 30,
    },
};

/**
 * SalesOrderTemplateSettings
 *
 * Provides configuration for sales order document templates, branding,
 * display options, and live document previews.
 *
 * Responsibilities:
 * - Manage sales order template selection.
 * - Configure document branding colors.
 * - Enable or disable QR codes on generated sales orders.
 * - Select and preview sales order logos.
 * - Render live previews using the selected template.
 * - Persist configuration through the existing backend endpoint.
 *
 * Architecture:
 * - Uses Inertia useForm for configuration state.
 * - Separates preview rendering from configuration controls.
 * - Uses ResizeObserver to synchronize preview height with the
 *   configuration column on desktop layouts.
 * - Uses the existing MediaPicker and IframePortal components.
 *
 * Accessibility:
 * - Uses semantic forms, fieldsets, labels, and section headings.
 * - Provides accessible names for color selection controls.
 * - Exposes validation and asynchronous feedback.
 * - Supports keyboard navigation for template and color selection.
 *
 * Performance:
 * - Memoizes translated template labels.
 * - Memoizes event handlers where beneficial.
 * - Uses ResizeObserver instead of continuous layout polling.
 * - Avoids unnecessary preview measurements.
 *
 * Extension points:
 * - Supports additional sales order templates.
 * - Allows additional brand colors.
 * - Can accommodate more document display preferences.
 */
export default function SalesOrderTemplateSettings() {
    const { t: translate } = useTranslation();

    const { settings } = usePage<{ settings: SalesOrderTemplatePageSettings }>().props;

    // State

    const [saving, setSaving] = useState(false);
    const [settingsHeight, setSettingsHeight] = useState(0);
    const [isLoadingLogo, setIsLoadingLogo] = useState(false);

    const settingsRef = useRef<HTMLDivElement | null>(null);
    const logoRequestRef = useRef(0);

    const { data, setData, errors } = useForm<SalesOrderTemplateSettingsData>({
        sales_order_template: Object.hasOwn(templateComponents, settings.sales_order_template ?? '')
            ? (settings.sales_order_template as TemplateKey)
            : 'template1',
        sales_order_color: settings.sales_order_color || 'ffffff',
        sales_order_qr_enabled: settings.sales_order_qr_enabled === 'on' || settings.sales_order_qr_enabled === true,
        sales_order_logo_id: settings.sales_order_logo_id || null,
        sales_order_logo_url: settings.sales_order_logo || null,
    });

    /**
     * Sales order template labels.
     *
     * Each translation string is explicitly passed to translate()
     * so the PHP translation extraction process can discover it.
     *
     * useMemo keeps the configuration stable between renders while
     * allowing labels to update when the active language changes.
     */
    const templates = useMemo<Record<TemplateKey, string>>(
        () => ({
            template1: translate('Sales order template 1'),
            template2: translate('Sales order template 2'),
            template3: translate('Sales order template 3'),
            template4: translate('Sales order template 4'),
            template5: translate('Sales order template 5'),
            template6: translate('Sales order template 6'),
            template7: translate('Sales order template 7'),
            template8: translate('Sales order template 8'),
            template9: translate('Sales order template 9'),
            template10: translate('Sales order template 10'),
        }),
        [translate],
    );

    // Preview measurement

    useEffect(() => {
        const element = settingsRef.current;

        if (!element || typeof ResizeObserver === 'undefined') {
            return;
        }

        /**
         * Keeps the preview viewport aligned with the configuration
         * column without observing the preview itself.
         */
        const observer = new ResizeObserver(([entry]) => {
            const height = Math.ceil(entry.contentRect.height);

            setSettingsHeight((previousHeight) => (previousHeight === height ? previousHeight : height));
        });

        observer.observe(element);

        return () => {
            observer.disconnect();
        };
    }, []);

    // Template selection

    const SelectedTemplate = templateComponents[data.sales_order_template];

    // Logo selection

    /**
     * Resolves the selected media library item to its original URL.
     *
     * A request identifier prevents an older asynchronous response
     * from overwriting a more recently selected logo.
     */
    const handleLogoSelect = useCallback(
        async (logoId: string | null) => {
            const requestId = ++logoRequestRef.current;

            setData('sales_order_logo_id', logoId);
            setIsLoadingLogo(Boolean(logoId));

            if (!logoId) {
                setData('sales_order_logo_url', null);
                setIsLoadingLogo(false);
                return;
            }

            try {
                const response = await fetch(route('media-library.media.index'), {
                    method: 'GET',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error('Failed to retrieve media.');
                }

                const result: SalesOrderMediaResponse = await response.json();

                const selectedMedia = result.data?.find((media) => String(media.id) === String(logoId));

                if (requestId !== logoRequestRef.current) {
                    return;
                }

                if (!selectedMedia) {
                    throw new Error('Selected logo could not be found.');
                }

                setData('sales_order_logo_url', selectedMedia.original_url);
            } catch (error) {
                if (requestId !== logoRequestRef.current) {
                    return;
                }

                console.error('Failed to retrieve selected logo:', error);

                setData('sales_order_logo_url', null);

                toast.error(translate('Unable to load the selected logo. Please try again.'));
            } finally {
                if (requestId === logoRequestRef.current) {
                    setIsLoadingLogo(false);
                }
            }
        },
        [setData, translate],
    );

    // Form handlers

    /**
     * Updates the selected sales order template.
     */
    const handleTemplateChange = useCallback(
        (value: string) => {
            if (Object.hasOwn(templateComponents, value)) {
                setData('sales_order_template', value as TemplateKey);
            }
        },
        [setData],
    );

    /**
     * Updates the sales order branding color.
     */
    const handleColorChange = useCallback(
        (color: string) => {
            setData('sales_order_color', color);
        },
        [setData],
    );

    /**
     * Updates QR code visibility.
     */
    const handleQrChange = useCallback(
        (checked: boolean) => {
            setData('sales_order_qr_enabled', checked);
        },
        [setData],
    );

    /**
     * Submits sales order template configuration to the backend.
     *
     * Preserves the existing endpoint, JSON request structure,
     * and response handling behavior.
     */
    const handleSubmit = useCallback(
        async (event: React.SubmitEvent<HTMLFormElement>) => {
            event.preventDefault();

            if (saving || isLoadingLogo) {
                return;
            }

            setSaving(true);

            const toastId = toast.loading(translate('Saving sales order template settings...'));

            try {
                const response = await fetch(route('settings.sales-order-template'), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        sales_order_template: data.sales_order_template,
                        sales_order_color: data.sales_order_color,
                        sales_order_qr_enabled: data.sales_order_qr_enabled,
                        sales_order_logo_id: data.sales_order_logo_id,
                    }),
                });

                const result: {
                    success?: string;
                    error?: string;
                    message?: string;
                } = await response.json();

                if (!response.ok) {
                    throw new Error(result.message || 'Failed to update sales order template settings.');
                }

                if (result.success) {
                    toast.success(result.success);
                } else if (result.error) {
                    toast.error(result.error);
                } else {
                    toast.error(translate(result.message || 'Failed to update sales order template settings.'));
                }
            } catch (error) {
                toast.error(error instanceof Error ? translate(error.message) : translate('Failed to update sales order template settings.'));
            } finally {
                setSaving(false);
                toast.dismiss(toastId);
            }
        },
        [data.sales_order_color, data.sales_order_logo_id, data.sales_order_qr_enabled, data.sales_order_template, isLoadingLogo, saving, translate],
    );

    /**
     * Renders the currently selected sales order template inside an isolated
     * preview portal.
     *
     * The preview uses representative data and reflects current
     * branding and display settings without persisting changes.
     */
    const previewSettings = {
        ...mockData.settings,
        sales_order_logo: data.sales_order_logo_url,
        logo_dark: settings.logo_dark ?? resolveImageUrl(kakbimaLogoLight),
    };

    /**
     * Renders the currently selected sales order template inside an
     * isolated preview portal.
     *
     * The preview uses representative data and reflects current
     * branding and display settings without persisting changes.
     */
    const previewStyles = {
        invoicePreviewMain: {
            maxWidth: '1000px',
        },
    };

    return (
        <SettingsSection
            title={translate('Sales order templates')}
            description={translate('Customize the layout, branding, and display options for your sales orders.')}
            action={
                <Button type="submit" form="sales-order-template-settings-form" disabled={saving || isLoadingLogo} size="lg">
                    {saving ? translate('Saving...') : translate('Save changes')}
                </Button>
            }
        >
            <form
                id="sales-order-template-settings-form"
                autoComplete="off"
                onSubmit={handleSubmit}
                aria-busy={saving || isLoadingLogo}
                className="space-y-6"
            >
                <div aria-hidden="true" className="border-border border-t" />

                <div className="grid grid-cols-1 gap-6 py-2 min-[1300px]:grid-cols-[320px_minmax(0,1fr)] min-[1300px]:items-start">
                    {/* Configuration column */}

                    <div ref={settingsRef} className="min-w-0 space-y-7">
                        {/* Template selection */}

                        <section aria-labelledby="sales-order-template-heading" className="space-y-4">
                            <div className="flex items-start gap-3">
                                <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <FileText className="size-5" aria-hidden="true" />
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h3 id="sales-order-template-heading" className="text-foreground text-sm font-semibold">
                                        {translate('Template settings')}
                                    </h3>

                                    <p className="text-muted-foreground text-sm">
                                        {translate('Choose the appearance and layout of your sales orders.')}
                                    </p>
                                </div>
                            </div>

                            <div className="space-y-2">
                                <Select value={data.sales_order_template} onValueChange={handleTemplateChange}>
                                    <SelectTrigger label={translate('Sales order template')}>
                                        <SelectValue placeholder={translate('Select a template')} />
                                    </SelectTrigger>

                                    <SelectContent>
                                        {Object.entries(templates).map(([key, name]) => (
                                            <SelectItem key={key} value={key}>
                                                {name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>

                                {errors.sales_order_template && (
                                    <p role="alert" className="text-destructive text-sm">
                                        {translate(errors.sales_order_template)}
                                    </p>
                                )}
                            </div>
                        </section>

                        {/* Display options */}

                        <section aria-labelledby="sales-order-display-heading" className="border-border space-y-4 border-t pt-6">
                            <div className="space-y-1">
                                <h3 id="sales-order-display-heading" className="text-foreground text-sm font-semibold">
                                    {translate('Display options')}
                                </h3>

                                <p className="text-muted-foreground text-sm">
                                    {translate('Customize additional elements displayed on your sales orders.')}
                                </p>
                            </div>

                            <div className="border-border bg-card flex items-center justify-between gap-4 rounded-xl border p-4">
                                <div className="flex min-w-0 items-start gap-3">
                                    <div className="bg-muted flex size-9 shrink-0 items-center justify-center rounded-lg">
                                        <QrCode className="text-muted-foreground size-4" aria-hidden="true" />
                                    </div>

                                    <div className="min-w-0 space-y-1">
                                        <Label htmlFor="sales_order_qr_enabled" className="text-sm font-medium">
                                            {translate('Display QR code')}
                                        </Label>

                                        <p className="text-muted-foreground text-xs">{translate('Include a QR code on generated sales orders.')}</p>
                                    </div>
                                </div>

                                <Switch
                                    id="sales_order_qr_enabled"
                                    checked={data.sales_order_qr_enabled}
                                    onCheckedChange={handleQrChange}
                                    aria-label={translate('Display QR code')}
                                />
                            </div>
                        </section>

                        {/* Brand customization */}

                        <section aria-labelledby="sales-order-brand-heading" className="border-border space-y-5 border-t pt-6">
                            <div className="flex items-start gap-3">
                                <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <Palette className="size-5" aria-hidden="true" />
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h3 id="sales-order-brand-heading" className="text-foreground text-sm font-semibold">
                                        {translate('Brand customization')}
                                    </h3>

                                    <p className="text-muted-foreground text-sm">
                                        {translate('Personalize your sales orders with your preferred colors and logo.')}
                                    </p>
                                </div>
                            </div>

                            {/* Color selection */}

                            <fieldset className="space-y-3">
                                <p className="text-muted-foreground text-xs">
                                    {translate('Choose the primary accent color used in your sales order documents.')}
                                </p>

                                <div className="flex flex-wrap gap-2">
                                    {colors.map((color) => {
                                        const isSelected = data.sales_order_color === color;
                                        const isLightColor = color === 'ffffff';

                                        return (
                                            <label key={color} className="group relative cursor-pointer">
                                                <input
                                                    type="radio"
                                                    name="sales_order_color"
                                                    value={color}
                                                    checked={isSelected}
                                                    onChange={() => handleColorChange(color)}
                                                    aria-label={`#${color}`}
                                                    className="peer sr-only"
                                                />

                                                <span
                                                    className={`peer-focus-visible:outline-ring flex size-9 items-center justify-center rounded-lg border-2 transition-[border-color,transform] duration-150 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 motion-reduce:transition-none ${
                                                        isSelected
                                                            ? 'border-primary ring-primary/20 ring-offset-background ring-2 ring-offset-2'
                                                            : 'border-border group-hover:scale-105'
                                                    }`}
                                                    style={{
                                                        backgroundColor: `#${color}`,
                                                    }}
                                                >
                                                    {isSelected && (
                                                        <Check
                                                            aria-hidden="true"
                                                            className={`size-4 drop-shadow ${isLightColor ? 'text-black' : 'text-white'}`}
                                                        />
                                                    )}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>

                                <p className="text-muted-foreground text-xs">
                                    {translate('Selected color')}:
                                    <span className="text-foreground ml-1 font-medium uppercase">#{data.sales_order_color}</span>
                                </p>
                            </fieldset>

                            {/* Logo selection */}

                            <div className="border-border space-y-3 border-t pt-5">
                                <div className="flex items-start gap-3">
                                    <div className="bg-primary/10 text-primary flex size-9 shrink-0 items-center justify-center rounded-full">
                                        <ImageIcon className="size-[18px]" aria-hidden="true" />
                                    </div>

                                    <div>
                                        <h3 className="text-foreground text-sm font-semibold">{translate('Sales order logo')}</h3>

                                        <p className="text-muted-foreground mt-1 text-sm">
                                            {translate('Select the logo displayed on generated sales orders.')}
                                        </p>
                                    </div>
                                </div>

                                <MediaPicker
                                    label={translate('Select file')}
                                    value={data.sales_order_logo_id || ''}
                                    onChange={handleLogoSelect}
                                    showPreview
                                    returnType="id"
                                />

                                {isLoadingLogo && (
                                    <p role="status" aria-live="polite" className="text-muted-foreground flex items-center gap-2 text-xs">
                                        <RefreshCw className="size-3 animate-spin motion-reduce:animate-none" />
                                        {translate('Loading selected logo...')}
                                    </p>
                                )}

                                {errors.sales_order_logo && (
                                    <p role="alert" className="text-destructive text-sm">
                                        {translate(errors.sales_order_logo)}
                                    </p>
                                )}
                            </div>
                        </section>
                    </div>

                    {/* Preview column */}

                    <section aria-labelledby="sales-order-preview-heading" className="min-w-0 space-y-3">
                        <div className="flex items-start gap-3">
                            <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-lg">
                                <FileText className="size-5" aria-hidden="true" />
                            </div>

                            <div className="min-w-0 space-y-1">
                                <h3 id="sales-order-preview-heading" className="text-foreground text-sm font-semibold">
                                    {translate('Live preview')}
                                </h3>

                                <p className="text-muted-foreground text-sm">
                                    {translate('See how your sales order template will look with your selected branding.')}
                                </p>
                            </div>
                        </div>

                        <div
                            className="border-border min-w-0 overflow-auto rounded-xl border bg-white min-[1300px]:sticky min-[1300px]:top-6"
                            style={{
                                height: settingsHeight > 25 ? `${settingsHeight - 25}px` : 'auto',
                            }}
                            aria-label={translate('Sales order document preview')}
                        >
                            {SelectedTemplate ? (
                                <div className="w-full origin-top scale-90 transform pt-10">
                                    <IframePortal>
                                        <SelectedTemplate
                                            salesOrder={mockData.salesOrder}
                                            items={mockData.items}
                                            taxesData={mockData.taxesData}
                                            settings={previewSettings}
                                            color={data.sales_order_color}
                                            qr_invoice={data.sales_order_qr_enabled ? 'on' : 'off'}
                                            qrCodeSvg={null}
                                            styles={previewStyles}
                                        />
                                    </IframePortal>
                                </div>
                            ) : (
                                <div role="status" className="flex min-h-64 flex-col items-center justify-center gap-3 p-6 text-center">
                                    <FileText className="text-muted-foreground size-8" aria-hidden="true" />

                                    <p className="text-muted-foreground text-sm">{translate('Preview is unavailable for this template.')}</p>
                                </div>
                            )}
                        </div>
                    </section>
                </div>
            </form>
        </SettingsSection>
    );
}
