import { Component } from '@angular/core';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { AuthSessionService } from '../auth/auth-session.service';
import { EthiopianDateInputComponent } from './ethiopian-date-input.component';

@Component({
  standalone: true,
  imports: [ReactiveFormsModule, EthiopianDateInputComponent],
  template: '<label for="test-date">Test date</label><app-ethiopian-date-input inputId="test-date" [formControl]="date" /><app-ethiopian-date-input inputId="required-date" [formControl]="requiredDate" [required]="true" />',
})
class DateInputHostComponent {
  readonly date = new FormControl<string | null>('2026-09-11');
  readonly requiredDate = new FormControl<string | null>(null);
}

describe('EthiopianDateInputComponent', () => {
  let fixture: ComponentFixture<DateInputHostComponent>;

  beforeEach(() => {
    TestBed.configureTestingModule({
      imports: [DateInputHostComponent],
      providers: [
        {
          provide: AuthSessionService,
          useValue: {
            activeTenant: () => ({
              id: 'tenant-1',
              code: 'ET-TEST',
              name: 'Ethiopia test tenant',
              locale: 'en',
              timezone: 'Africa/Addis_Ababa',
              membership_role: 'OWNER',
            }),
          },
        },
      ],
    });
    fixture = TestBed.createComponent(DateInputHostComponent);
    fixture.detectChanges();
  });

  afterEach(() => {
    fixture.destroy();
    TestBed.resetTestingModule();
  });

  function input(): HTMLInputElement {
    return fixture.nativeElement.querySelector('input') as HTMLInputElement;
  }

  function calendarSelect(): HTMLSelectElement {
    return fixture.nativeElement.querySelector('select') as HTMLSelectElement;
  }

  it('keeps the form value in canonical Gregorian ISO form by default', () => {
    expect(input().type).toBe('date');
    expect(input().id).toBe('test-date');
    expect(input().value).toBe('2026-09-11');
    expect(fixture.componentInstance.date.value).toBe('2026-09-11');
  });

  it('switches to Ethiopian entry and converts it to the canonical Gregorian form value', () => {
    calendarSelect().value = 'ethiopic';
    calendarSelect().dispatchEvent(new Event('change'));
    fixture.detectChanges();

    expect(input().type).toBe('text');
    expect(input().value).toBe('2019-01-01');

    input().value = '2019-03-23';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();

    expect(fixture.componentInstance.date.value).toBe('2026-12-02');
    expect(fixture.componentInstance.date.valid).toBe(true);
  });

  it('round-trips the sixth Pagume day for a leap year', () => {
    calendarSelect().value = 'ethiopic';
    calendarSelect().dispatchEvent(new Event('change'));
    fixture.detectChanges();

    input().value = '2019-13-06';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();

    expect(fixture.componentInstance.date.value).toBe('2027-09-11');
    expect(fixture.componentInstance.date.valid).toBe(true);
  });

  it('marks invalid Ethiopian input invalid without overwriting the last canonical value', () => {
    calendarSelect().value = 'ethiopic';
    calendarSelect().dispatchEvent(new Event('change'));
    fixture.detectChanges();

    input().value = '2016-13-06';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();

    expect(fixture.componentInstance.date.value).toBe('2026-09-11');
    expect(fixture.componentInstance.date.invalid).toBe(true);
    expect(fixture.nativeElement.querySelector('[role="alert"]')?.textContent).toContain('valid Ethiopian date');
  });

  it('enforces a dynamically required canonical date field', () => {
    expect(fixture.componentInstance.requiredDate.invalid).toBe(true);

    const requiredInput = fixture.nativeElement.querySelector('#required-date') as HTMLInputElement;
    requiredInput.value = '2026-12-02';
    requiredInput.dispatchEvent(new Event('input'));
    fixture.detectChanges();

    expect(fixture.componentInstance.requiredDate.value).toBe('2026-12-02');
    expect(fixture.componentInstance.requiredDate.valid).toBe(true);
  });

  it('marks the control touched on blur and respects disabled form state', () => {
    input().dispatchEvent(new Event('blur'));
    fixture.detectChanges();
    expect(fixture.componentInstance.date.touched).toBe(true);

    fixture.componentInstance.date.disable();
    fixture.detectChanges();
    expect(input().disabled).toBe(true);
    expect(calendarSelect().disabled).toBe(true);
  });
});
