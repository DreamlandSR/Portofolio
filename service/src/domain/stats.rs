//! Pengelompokan agregat harian ke periode day/week/month (tanpa DB).
//!
//! Pengunjung unik per periode = jumlah pengunjung unik HARIAN (docs/ARSITEKTUR.md K-08):
//! salt berganti tiap hari, jadi pengunjung tidak bisa dikaitkan antarhari.

use std::collections::BTreeMap;

use serde::{Deserialize, Serialize};
use time::{Date, Duration};

#[derive(Debug, Clone, Copy, PartialEq, Eq, Serialize, Deserialize)]
#[serde(rename_all = "snake_case")]
pub enum Interval {
    Day,
    Week,
    Month,
}

impl Interval {
    /// Tanggal awal periode yang memuat `hari` (Senin untuk week, tanggal 1 untuk month).
    pub fn awal(self, hari: Date) -> Date {
        match self {
            Self::Day => hari,
            Self::Week => {
                hari - Duration::days(i64::from(hari.weekday().number_days_from_monday()))
            }
            Self::Month => hari.replace_day(1).unwrap_or(hari),
        }
    }

    /// Tanggal awal periode berikutnya.
    fn berikut(self, awal: Date) -> Option<Date> {
        match self {
            Self::Day => awal.next_day(),
            Self::Week => awal.checked_add(Duration::days(7)),
            Self::Month => {
                let (tahun, bulan) = if awal.month() == time::Month::December {
                    (awal.year() + 1, time::Month::January)
                } else {
                    (awal.year(), awal.month().next())
                };
                Date::from_calendar_date(tahun, bulan, 1).ok()
            }
        }
    }
}

/// Agregat satu hari: jumlah pageview dan pengunjung unik hari itu.
#[derive(Debug, Clone, Copy, PartialEq, Eq, Default)]
pub struct Harian {
    pub pageviews: u64,
    pub unique_visitors: u64,
}

#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
pub struct Periode {
    pub period: Date,
    pub pageviews: u64,
    pub unique_visitors: u64,
}

/// Deret waktu lengkap dari periode yang memuat `dari` sampai yang memuat `sampai`;
/// periode tanpa data tetap ada dengan nilai 0. Hari di luar rentang diabaikan.
pub fn deret(
    harian: &BTreeMap<Date, Harian>,
    dari: Date,
    sampai: Date,
    interval: Interval,
) -> Vec<Periode> {
    let mut hasil = Vec::new();
    let mut awal = interval.awal(dari);

    while awal <= sampai {
        let berikut = interval.berikut(awal);
        let mut periode = Periode {
            period: awal,
            pageviews: 0,
            unique_visitors: 0,
        };

        for (_, h) in harian
            .range(awal.max(dari)..)
            .take_while(|(hari, _)| **hari <= sampai && berikut.is_none_or(|b| **hari < b))
        {
            periode.pageviews += h.pageviews;
            periode.unique_visitors += h.unique_visitors;
        }
        hasil.push(periode);

        match berikut {
            Some(b) => awal = b,
            None => break,
        }
    }

    hasil
}

#[cfg(test)]
mod tests {
    use time::macros::date;

    use super::*;

    fn data(isi: &[(Date, u64, u64)]) -> BTreeMap<Date, Harian> {
        isi.iter()
            .map(|&(d, p, u)| {
                (
                    d,
                    Harian {
                        pageviews: p,
                        unique_visitors: u,
                    },
                )
            })
            .collect()
    }

    #[test]
    fn awal_periode_week_senin_dan_month_tanggal_1() {
        // 2026-12-10 adalah Kamis.
        assert_eq!(
            Interval::Week.awal(date!(2026 - 12 - 10)),
            date!(2026 - 12 - 07)
        );
        assert_eq!(
            Interval::Week.awal(date!(2026 - 12 - 07)),
            date!(2026 - 12 - 07)
        );
        assert_eq!(
            Interval::Week.awal(date!(2026 - 12 - 13)),
            date!(2026 - 12 - 07),
            "Minggu ikut pekan Senin sebelumnya"
        );
        assert_eq!(
            Interval::Month.awal(date!(2026 - 12 - 31)),
            date!(2026 - 12 - 01)
        );
        assert_eq!(
            Interval::Day.awal(date!(2026 - 12 - 31)),
            date!(2026 - 12 - 31)
        );
    }

    #[test]
    fn deret_harian_mengisi_nol_untuk_hari_kosong() {
        let h = data(&[(date!(2026 - 12 - 01), 5, 2), (date!(2026 - 12 - 03), 7, 3)]);
        let d = deret(
            &h,
            date!(2026 - 12 - 01),
            date!(2026 - 12 - 04),
            Interval::Day,
        );

        assert_eq!(
            d.iter()
                .map(|p| (p.period, p.pageviews, p.unique_visitors))
                .collect::<Vec<_>>(),
            vec![
                (date!(2026 - 12 - 01), 5, 2),
                (date!(2026 - 12 - 02), 0, 0),
                (date!(2026 - 12 - 03), 7, 3),
                (date!(2026 - 12 - 04), 0, 0),
            ]
        );
    }

    #[test]
    fn deret_mingguan_menjumlahkan_unik_harian_dan_periode_parsial() {
        // Rentang Rabu 2026-12-02 .. Selasa 2026-12-15 → pekan 11-30, 12-07, 12-14.
        let h = data(&[
            (date!(2026 - 12 - 01), 100, 100), // di luar rentang (Selasa sebelum `dari`)
            (date!(2026 - 12 - 02), 4, 2),
            (date!(2026 - 12 - 06), 6, 3),
            (date!(2026 - 12 - 07), 1, 1),
            (date!(2026 - 12 - 15), 2, 2),
            (date!(2026 - 12 - 16), 100, 100), // di luar rentang
        ]);
        let d = deret(
            &h,
            date!(2026 - 12 - 02),
            date!(2026 - 12 - 15),
            Interval::Week,
        );

        assert_eq!(
            d.iter()
                .map(|p| (p.period, p.pageviews, p.unique_visitors))
                .collect::<Vec<_>>(),
            vec![
                (date!(2026 - 11 - 30), 10, 5),
                (date!(2026 - 12 - 07), 1, 1),
                (date!(2026 - 12 - 14), 2, 2)
            ]
        );
    }

    #[test]
    fn deret_bulanan_melintasi_tahun() {
        let h = data(&[
            (date!(2026 - 12 - 31), 3, 1),
            (date!(2027 - 01 - 01), 2, 2),
            (date!(2027 - 02 - 10), 1, 1),
        ]);
        let d = deret(
            &h,
            date!(2026 - 12 - 15),
            date!(2027 - 02 - 10),
            Interval::Month,
        );

        assert_eq!(
            d.iter()
                .map(|p| (p.period, p.pageviews))
                .collect::<Vec<_>>(),
            vec![
                (date!(2026 - 12 - 01), 3),
                (date!(2027 - 01 - 01), 2),
                (date!(2027 - 02 - 01), 1)
            ]
        );
    }

    #[test]
    fn rentang_satu_hari() {
        let d = deret(
            &BTreeMap::new(),
            date!(2026 - 12 - 10),
            date!(2026 - 12 - 10),
            Interval::Month,
        );
        assert_eq!(
            d,
            vec![Periode {
                period: date!(2026 - 12 - 01),
                pageviews: 0,
                unique_visitors: 0
            }]
        );
    }
}
