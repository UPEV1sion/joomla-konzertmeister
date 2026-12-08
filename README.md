# mod\_konzertmeister

Joomla 4/5+ site module displaying [Konzertmeister](https://konzertmeister.app) appointments with caching, `de-DE`/`en-GB` translations, and `.ics`/Google Calendar export.

## Install

1. Zip whole project into `mod_konzertmeister.zip`. (Linux: `zip -r mod_konzertmeister.zip . -x ".git/*"`)
2. Install via System $\to$ Install $\to$ Extensions in Joomla.
3. Configure and publish the module under Content $\to$ Site Modules.

## Configuration

| Parameter                          | Description                                                                                   | Default                        |
| :---                               | :---                                                                                          | :---                           |
| API Key                            | Konzertmeister `X-KM-ORG-API-KEY` header value                                                | —                              |
| Endpoint                           | API endpoint path or full URL                                                                 | `/api/v4/org/m2m/appointments` |
| Appointment Type IDs               | Comma-separated type IDs (`1` = Rehearsal, `2` = Performance, `3` = Other, `6` = Information) | `1,2`                          |
| Display                            | `upcoming`, `past`, `both`, or `year`                                                         | `upcoming`                     |
| Past appointments: lookback period | Number of days to look back for past events                                                   | `90`                           |
| Limit                              | Maximum number of events displayed (ignored in full-year mode)                                | `10`                           |
| Cache                              | Cache duration in minutes                                                                     | `15`                           |

## License

GNU General Public License version 2 or later. See [LICENSE](LICENSE) for details.
