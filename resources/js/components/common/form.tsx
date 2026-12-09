import { cn } from '@/lib/utils';
import { forwardRef, useState, type InputHTMLAttributes, type ReactNode, type SelectHTMLAttributes, type TextareaHTMLAttributes } from 'react';

interface FormFieldProps {
    label: string;
    htmlFor?: string;
    required?: boolean;
    error?: string;
    hint?: string;
    className?: string;
    children: ReactNode;
}

export function FormField({ label, htmlFor, required, error, hint, className, children }: FormFieldProps) {
    return (
        <div className={cn('space-y-1.5', className)}>
            <label htmlFor={htmlFor} className="block text-xs font-medium text-slate-600 dark:text-slate-300">
                {label}
                {required ? <span className="ml-0.5 text-red-600">*</span> : null}
            </label>
            {children}
            {error ? <p className="text-xs text-red-600 dark:text-red-400">{error}</p> : hint ? <p className="text-xs text-slate-400 dark:text-slate-400">{hint}</p> : null}
        </div>
    );
}

const baseControlClass =
    'w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:border-accent-600 focus:ring-2 focus:ring-accent-600/15 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:placeholder:text-slate-500 dark:disabled:bg-slate-800/60 dark:disabled:text-slate-400';

export interface TextInputProps extends InputHTMLAttributes<HTMLInputElement> {
    hasError?: boolean;
}

export const TextInput = forwardRef<HTMLInputElement, TextInputProps>(({ className, hasError, ...props }, ref) => {
    return (
        <input
            ref={ref}
            className={cn(baseControlClass, hasError && 'border-red-400 focus:border-red-500 focus:ring-red-500/15', className)}
            {...props}
        />
    );
});
TextInput.displayName = 'TextInput';

export interface PasswordInputProps extends Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> {
    hasError?: boolean;
}

export const PasswordInput = forwardRef<HTMLInputElement, PasswordInputProps>(({ className, hasError, ...props }, ref) => {
    const [visible, setVisible] = useState(false);

    return (
        <div className="relative">
            <input
                ref={ref}
                type={visible ? 'text' : 'password'}
                className={cn(
                    baseControlClass,
                    'pr-24',
                    hasError && 'border-red-400 focus:border-red-500 focus:ring-red-500/15',
                    className,
                )}
                {...props}
            />
            <button
                type="button"
                tabIndex={-1}
                onClick={() => setVisible((prev) => !prev)}
                className="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3.5 text-xs font-medium text-accent-600 hover:text-accent-700"
            >
                {visible ? 'Sembunyikan' : 'Tampilkan'}
            </button>
        </div>
    );
});
PasswordInput.displayName = 'PasswordInput';

export interface SelectOption {
    value: string;
    label: string;
}

export interface SelectInputProps extends SelectHTMLAttributes<HTMLSelectElement> {
    options?: SelectOption[];
    placeholder?: string;
    hasError?: boolean;
}

export const SelectInput = forwardRef<HTMLSelectElement, SelectInputProps>(
    ({ className, options, placeholder, hasError, children, ...props }, ref) => {
        return (
            <select
                ref={ref}
                className={cn(baseControlClass, hasError && 'border-red-400 focus:border-red-500 focus:ring-red-500/15', className)}
                {...props}
            >
                {placeholder ? <option value="">{placeholder}</option> : null}
                {options
                    ? options.map((opt) => (
                          <option key={opt.value} value={opt.value}>
                              {opt.label}
                          </option>
                      ))
                    : children}
            </select>
        );
    },
);
SelectInput.displayName = 'SelectInput';

export interface TextareaInputProps extends TextareaHTMLAttributes<HTMLTextAreaElement> {
    hasError?: boolean;
}

export const TextareaInput = forwardRef<HTMLTextAreaElement, TextareaInputProps>(({ className, hasError, ...props }, ref) => {
    return (
        <textarea
            ref={ref}
            className={cn(baseControlClass, 'min-h-[84px]', hasError && 'border-red-400 focus:border-red-500 focus:ring-red-500/15', className)}
            {...props}
        />
    );
});
TextareaInput.displayName = 'TextareaInput';

export interface SegmentedOption<T extends string> {
    value: T;
    label: string;
}

interface SegmentedControlProps<T extends string> {
    options: SegmentedOption<T>[];
    value: T;
    onChange: (value: T) => void;
    className?: string;
}

export function SegmentedControl<T extends string>({ options, value, onChange, className }: SegmentedControlProps<T>) {
    return (
        <div className={cn('inline-flex flex-wrap gap-1.5', className)}>
            {options.map((option) => {
                const active = option.value === value;
                return (
                    <button
                        key={option.value}
                        type="button"
                        onClick={() => onChange(option.value)}
                        className={cn(
                            'cursor-pointer rounded-lg border px-3.5 py-1.5 text-sm font-medium transition-colors',
                            active
                                ? 'border-accent-600 bg-accent-soft text-accent-600'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800',
                        )}
                    >
                        {option.label}
                    </button>
                );
            })}
        </div>
    );
}
