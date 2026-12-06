import { Component, effect, forwardRef, inject, Input, signal } from '@angular/core';
import {
  AbstractControl,
  ControlValueAccessor,
  NG_VALIDATORS,
  NG_VALUE_ACCESSOR,
  ValidationErrors,
  Validator,
} from '@angular/forms';

import { EthiopiaLocaleService } from './ethiopia-locale.service';

@Component({
  selector: 'app-tenant-datetime-input',
  standalone: true,
  templateUrl: './tenant-datetime-input.component.html',
  styleUrl: './tenant-datetime-input.component.css',
  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => TenantDateTimeInputComponent),
      multi: true,
    },
    {
      provide: NG_VALIDATORS,
      useExisting: forwardRef(() => TenantDateTimeInputComponent),
      multi: true,
    },
  ],
})
export class TenantDateTimeInputComponent implements ControlValueAccessor, Validator {
  @Input({ required: true }) inputId!: string;

  private requiredValue = false;

  @Input()
  set required(value: boolean) {
    this.requiredValue = value;
    this.onValidatorChange();
  }

  get required(): boolean {
    return this.requiredValue;
  }

  private readonly locale = inject(EthiopiaLocaleService);

  readonly displayValue = signal('');
  readonly error = signal('');
  readonly disabled = signal(false);

  private canonicalValue: string | null = null;
  private onChange: (value: string | null) => void = () => {};
  private onTouched: () => void = () => {};
  private onValidatorChange: () => void = () => {};

  private readonly tenantZoneEffect = effect(() => {
    this.locale.profile.timeZone;
    this.syncDisplayValue();
  });

  get timeZoneLabel(): string {
    return this.locale.profile.timeZone;
  }

  get timeZoneHint(): string {
    return this.locale.message('canonicalDateTimeHint');
  }

  writeValue(value: string | null): void {
    this.canonicalValue = value?.trim() || null;
    this.error.set('');
    this.syncDisplayValue();
    this.onValidatorChange();
  }

  registerOnChange(fn: (value: string | null) => void): void {
    this.onChange = fn;
  }

  registerOnTouched(fn: () => void): void {
    this.onTouched = fn;
  }

  registerOnValidatorChange(fn: () => void): void {
    this.onValidatorChange = fn;
  }

  setDisabledState(isDisabled: boolean): void {
    this.disabled.set(isDisabled);
  }

  validate(_control: AbstractControl): ValidationErrors | null {
    const errors: ValidationErrors = {};
    if (this.error()) errors['tenantDateTimeInvalid'] = true;
    if (this.requiredValue && !this.canonicalValue) errors['required'] = true;
    return Object.keys(errors).length ? errors : null;
  }

  handleInput(value: string): void {
    const raw = value.trim();
    if (!raw) {
      this.canonicalValue = null;
      this.displayValue.set('');
      this.error.set('');
      this.onChange(null);
      this.onValidatorChange();
      return;
    }

    try {
      const canonical = this.locale.tenantLocalDateTimeToUtc(raw);
      this.canonicalValue = canonical;
      this.displayValue.set(raw);
      this.error.set('');
      this.onChange(canonical);
    } catch {
      // Preserve the last valid canonical value; the form is invalid until corrected.
      this.displayValue.set(raw);
      this.error.set(this.locale.message('invalidTenantDateTime'));
    }

    this.onValidatorChange();
  }

  touch(): void {
    this.onTouched();
  }

  private syncDisplayValue(): void {
    if (!this.canonicalValue) {
      this.displayValue.set('');
      return;
    }

    try {
      this.displayValue.set(
        this.locale.utcTimestampToTenantLocalDateTime(this.canonicalValue),
      );
      this.error.set('');
    } catch {
      this.displayValue.set('');
      this.error.set(this.locale.message('invalidTenantDateTime'));
    }
  }
}
