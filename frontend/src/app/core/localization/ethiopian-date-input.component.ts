import { Component, forwardRef, inject, Input, signal } from '@angular/core';
import {
  AbstractControl,
  ControlValueAccessor,
  NG_VALIDATORS,
  NG_VALUE_ACCESSOR,
  ValidationErrors,
  Validator,
} from '@angular/forms';

import { EthiopiaLocaleService } from './ethiopia-locale.service';
import {
  ethiopianIsoToGregorianIso,
  gregorianIsoToEthiopianDate,
  gregorianIsoToEthiopianIso,
} from './ethiopian-calendar';

@Component({
  selector: 'app-ethiopian-date-input',
  standalone: true,
  templateUrl: './ethiopian-date-input.component.html',
  styleUrl: './ethiopian-date-input.component.css',
  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => EthiopianDateInputComponent),
      multi: true,
    },
    {
      provide: NG_VALIDATORS,
      useExisting: forwardRef(() => EthiopianDateInputComponent),
      multi: true,
    },
  ],
})
export class EthiopianDateInputComponent implements ControlValueAccessor, Validator {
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

  readonly calendar = signal<'gregory' | 'ethiopic'>('gregory');
  readonly displayValue = signal('');
  readonly error = signal('');
  readonly disabled = signal(false);

  private canonicalValue: string | null = null;
  private onChange: (value: string | null) => void = () => {};
  private onTouched: () => void = () => {};
  private onValidatorChange: () => void = () => {};

  get gregorianLabel(): string {
    return this.locale.message('gregorianCalendar');
  }

  get ethiopianLabel(): string {
    return this.locale.message('ethiopianCalendar');
  }

  get canonicalDateHint(): string {
    return this.locale.message('canonicalDateHint');
  }

  writeValue(value: string | null): void {
    this.canonicalValue = value || null;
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
    if (this.error()) errors['calendarDateInvalid'] = true;
    if (this.requiredValue && !this.canonicalValue) errors['required'] = true;
    return Object.keys(errors).length ? errors : null;
  }

  changeCalendar(value: string): void {
    if (value !== 'gregory' && value !== 'ethiopic') {
      return;
    }

    this.calendar.set(value);
    this.error.set('');
    this.syncDisplayValue();
    this.onValidatorChange();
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
      const canonical = this.calendar() === 'ethiopic' ? ethiopianIsoToGregorianIso(raw) : raw;
      gregorianIsoToEthiopianDate(canonical);
      this.canonicalValue = canonical;
      this.displayValue.set(raw);
      this.error.set('');
      this.onChange(canonical);
    } catch {
      this.displayValue.set(raw);
      this.error.set(this.calendar() === 'ethiopic'
        ? this.locale.message('invalidEthiopianDate')
        : 'Enter a valid Gregorian date as YYYY-MM-DD.');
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
      this.displayValue.set(this.calendar() === 'ethiopic'
        ? gregorianIsoToEthiopianIso(this.canonicalValue)
        : this.canonicalValue);
      this.error.set('');
    } catch {
      this.displayValue.set(this.canonicalValue);
      this.error.set('The stored date is not valid in the selected calendar.');
    }
  }
}
