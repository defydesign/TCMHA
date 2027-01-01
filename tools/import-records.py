#!/usr/bin/env python3
"""Send converted tcmha.org records to the new site as drafts, or undo that.

  python3 tools/import-records.py records.json --site https://tcmhanext.wpenginepowered.com
  python3 tools/import-records.py --undo --site ...          (says what it would remove)
  python3 tools/import-records.py --undo --confirm --site ...

The records hold contact names. Keep the file out of this public repository.
Signs in with TCMHA_WP_USER and TCMHA_WP_APP_PASSWORD (an Application Password) when they are set.
"""

import argparse
import base64
import collections
import json
import os
import sys
import urllib.error
import urllib.request

CHUNK = {"organizations": 5, "stories": 5, "locations": 20, "services": 20}
CITY_AREA = {"Colorado Springs": "Colorado Springs and El Paso County"}
TELLER = {"Woodland Park", "Divide", "Florissant", "Cripple Creek", "Victor", "Green Mountain Falls"}


def call(site, method, body):
    headers = {"Content-Type": "application/json", "Accept": "application/json", "User-Agent": "records-import/1"}
    user, password = os.environ.get("TCMHA_WP_USER"), os.environ.get("TCMHA_WP_APP_PASSWORD")
    if user and password:
        headers["Authorization"] = "Basic " + base64.b64encode(f"{user}:{password}".encode()).decode()
    request = urllib.request.Request(site.rstrip("/") + "/wp-json/tcmha/v1/import", json.dumps(body).encode(), headers, method=method)
    try:
        with urllib.request.urlopen(request, timeout=280) as response:
            return json.load(response)
    except urllib.error.HTTPError as error:
        sys.exit(f"{error.code}: {error.read().decode()[:500]}")


def prepare(data):
    """Add what the importer needs that the file holds elsewhere."""
    notes = collections.defaultdict(list)
    for item in data.get("needs_checking", []):
        notes[item["live_id"]].append(item["check"])
    tags = collections.defaultdict(lambda: collections.defaultdict(list))
    for service in data["services"]:
        for name in ("topic", "audience", "area"):
            have = tags[service["organization"]][name]
            have.extend(tag for tag in service[name] if tag not in have)

    for org in data["organizations"]:
        org["alliance_member"] = org["alliance_member"] == "yes"
        org["check_notes"] = "\n".join(notes[org["live_id"]])
        org.update(tags[org["key"]])
    for place in data["locations"]:
        place["title"] = f'{place["organization_name"]}, {place["city"]}' if place["city"] else place["organization_name"]
        area = CITY_AREA.get(place["city"]) or (place["city"] if place["city"] in TELLER else "")
        place["area"] = [area] if area else []
    for story in data["stories"]:
        heading = f'<h2>{story["body_title"]}</h2>\n\n' if story["body_title"] else ""
        byline = f'{story["body_subtitle"]}\n\n' if story["body_subtitle"] else ""
        story["body"] = heading + byline + story["body"]
    return data


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument("file", nargs="?")
    parser.add_argument("--site", required=True)
    parser.add_argument("--batch", default="live-2027-01-01")
    parser.add_argument("--limit", type=int, help="only the first N organizations, with what belongs to them, and N stories")
    parser.add_argument("--undo", action="store_true")
    parser.add_argument("--confirm", action="store_true", help="with --undo, really remove")
    args = parser.parse_args()

    if args.undo:
        while True:
            answer = call(args.site, "DELETE", {"batch": args.batch, "dry_run": not args.confirm})
            print(answer)
            if not answer.get("remaining"):
                return
    if not args.file:
        parser.error("give the records file")

    with open(args.file, encoding="utf-8") as handle:
        data = prepare(json.load(handle))
    if args.limit:
        keep = {org["key"] for org in data["organizations"][: args.limit]}
        data["organizations"] = data["organizations"][: args.limit]
        data["stories"] = data["stories"][: args.limit]
        for kind in ("locations", "services"):
            data[kind] = [row for row in data[kind] if row["organization"] in keep]

    failed = False
    for kind in ("organizations", "locations", "services", "stories"):  # Services point to the first two.
        counts = collections.Counter()
        rows = data[kind]
        for start in range(0, len(rows), CHUNK[kind]):
            body = {"batch": args.batch, "kind": kind, "records": rows[start : start + CHUNK[kind]]}
            for result in call(args.site, "POST", body)["results"]:
                counts[result["status"]] += 1
                failed |= result["status"] == "error"
                for warning in result["warnings"]:
                    print(f'  {result["key"]}: {warning}')
        print(f"{kind}: {dict(counts)}", flush=True)
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
