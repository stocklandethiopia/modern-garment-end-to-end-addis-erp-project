import { Component, signal } from '@angular/core';
import { By } from '@angular/platform-browser';
import { FormControl, ReactiveFormsModule } from '@angular/forms';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { AuthSessionService, TenantMembership } from '../auth/auth-session.service';
import { TenantDateTimeInputComponent } from './tenant-datetime-input.component';

@Component({
  standalone: true,
  imports: [ReactiveFormsModule, TenantDateTimeInputComponent],
  template: '<label for="test-date-time">Observed at</label><app-tenant-datetime-input inputId="test-date-time" [formControl]="dateTime" /><app-tenant-datetime-input inputId="required-date-time" [formControl]="requiredDateTime" [required]="true" />',
})
class DateTimeInputHostComponent {
  readonly dateTime = new FormControl<string | null>('2026-12-01T21:30:00.000Z');
  readonly requiredDateTime = new FormControl<string | null>(null);
}

describe('TenantDateTimeInputComponent', () => {
  let fixture: ComponentFixture<DateTimeInputHostComponent>;
  let activeTenant: ReturnType<typeof signal<TenantMembership | null>>;

  beforeEach(() => {
    activeTenant = signal<TenantMembership | null>({
      id: 'tenant-addis',
      code: 'ET-ADDIS',
      name: 'Addis tenant',
      locale: 'en',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'OWNER',
    });

    TestBed.configureTestingModule({
      imports: [DateTimeInputHostComponent],
      providers: [
        { provide: AuthSessionService, useValue: { activeTenant: activeTenant.asReadonly() } },
      ],
    });
    fixture = TestBed.createComponent(DateTimeInputHostComponent);
    fixture.detectChanges();
  });

  afterEach(() => {
    fixture.destroy();
    TestBed.resetTestingModule();
  });

  function input(): HTMLInputElement {
    return fixture.nativeElement.querySelector('input') as HTMLInputElement;
  }

  it('displays a stored UTC instant in the active tenant time zone', () => {
    expect(input().type).toBe('datetime-local');
    expect(input().value).toBe('2026-12-02T00:30');

    activeTenant.update((tenant) => tenant ? { ...tenant, timezone: 'America/New_York' } : tenant);
    fixture.detectChanges();
    expect(input().value).toBe('2026-12-01T16:30');
    expect(fixture.componentInstance.dateTime.value).toBe('2026-12-01T21:30:00.000Z');
  });

  it('converts edited tenant-local time to an explicit UTC instant', () => {
    input().value = '2026-12-02T01:45';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();

    expect(fixture.componentInstance.dateTime.value).toBe('2026-12-01T22:45:00.000Z');
    expect(fixture.componentInstance.dateTime.valid).toBe(true);
  });

  it('rejects nonexistent and ambiguous tenant wall-clock times without overwriting the last valid UTC value', () => {
    activeTenant.update((tenant) => tenant ? { ...tenant, timezone: 'America/New_York' } : tenant);
    fixture.detectChanges();

    input().value = '2026-03-08T02:30';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();
    expect(fixture.componentInstance.dateTime.value).toBe('2026-12-01T21:30:00.000Z');
    expect(fixture.componentInstance.dateTime.invalid).toBe(true);

    input().value = '2026-11-01T01:30';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();
    expect(fixture.componentInstance.dateTime.value).toBe('2026-12-01T21:30:00.000Z');
    expect(fixture.componentInstance.dateTime.invalid).toBe(true);
    expect(fixture.nativeElement.querySelector('[role="alert"]')?.textContent).toContain('valid tenant-local');
  });

  it('accepts an empty optional control and rejects malformed wall-clock values', () => {
    input().value = '';
    input().dispatchEvent(new Event('input'));
    fixture.detectChanges();
    expect(fixture.componentInstance.dateTime.value).toBeNull();
    expect(fixture.componentInstance.dateTime.valid).toBe(true);

    const control = fixture.debugElement.query(By.directive(TenantDateTimeInputComponent))
      .componentInstance as TenantDateTimeInputComponent;
    control.handleInput('not-a-datetime');
    fixture.detectChanges();
    expect(fixture.componentInstance.dateTime.value).toBeNull();
    expect(fixture.componentInstance.dateTime.invalid).toBe(true);
  });

  it('enforces required tenant-local datetime input', () => {
    expect(fixture.componentInstance.requiredDateTime.invalid).toBe(true);

    const requiredInput = fixture.nativeElement.querySelector('#required-date-time') as HTMLInputElement;
    requiredInput.value = '2026-12-02T00:30';
    requiredInput.dispatchEvent(new Event('input'));
    fixture.detectChanges();

    expect(fixture.componentInstance.requiredDateTime.value).toBe('2026-12-01T21:30:00.000Z');
    expect(fixture.componentInstance.requiredDateTime.valid).toBe(true);
  });

  it('marks the control touched on blur and respects disabled form state', () => {
    input().dispatchEvent(new Event('blur'));
    fixture.detectChanges();
    expect(fixture.componentInstance.dateTime.touched).toBe(true);

    fixture.componentInstance.dateTime.disable();
    fixture.detectChanges();
    expect(input().disabled).toBe(true);
  });
});
