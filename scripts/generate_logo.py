import math
import os

def generate_svg():
    width = 800
    height = 800
    cx = 400
    cy = 400

    # Colors
    NAVY = "#0c3463"       # Primary municipal royal blue
    NAVY_DEEP = "#072448"  # Darker contrast
    WHITE = "#ffffff"
    
    # 1. Laurel Wreath Leaves
    R_wreath = 368
    leaf_paths = []
    
    # Generate left garland (from bottom 82 deg to top 268 deg)
    num_leaves = 22
    for i in range(num_leaves):
        frac = i / (num_leaves - 1)
        angle_deg = 82 + frac * 186
        rad = math.radians(angle_deg)
        lx = cx + R_wreath * math.cos(rad)
        ly = cy + R_wreath * math.sin(rad)
        
        tangent = angle_deg - 90
        leaf_paths.append(
            f'<path d="M 0,-18 C 10,-9 11,9 0,18 C -11,9 -10,-9 0,-18 Z" fill="{NAVY}" '
            f'transform="translate({lx:.1f},{ly:.1f}) rotate({tangent:.1f}) scale(1.1, 0.95)" />'
        )
        r_inner = R_wreath - 16
        lxi = cx + r_inner * math.cos(rad)
        lyi = cy + r_inner * math.sin(rad)
        leaf_paths.append(
            f'<path d="M 0,-12 C 7,-6 8,6 0,12 C -8,6 -7,-6 0,-12 Z" fill="{NAVY}" '
            f'transform="translate({lxi:.1f},{lyi:.1f}) rotate({tangent + 18:.1f}) scale(0.9, 0.8)" opacity="0.95" />'
        )

    # Generate right garland (mirrored)
    for i in range(num_leaves):
        frac = i / (num_leaves - 1)
        angle_deg = 98 - frac * 186
        rad = math.radians(angle_deg)
        lx = cx + R_wreath * math.cos(rad)
        ly = cy + R_wreath * math.sin(rad)
        
        tangent = angle_deg + 90
        leaf_paths.append(
            f'<path d="M 0,-18 C 10,-9 11,9 0,18 C -11,9 -10,-9 0,-18 Z" fill="{NAVY}" '
            f'transform="translate({lx:.1f},{ly:.1f}) rotate({tangent:.1f}) scale(1.1, 0.95)" />'
        )
        r_inner = R_wreath - 16
        lxi = cx + r_inner * math.cos(rad)
        lyi = cy + r_inner * math.sin(rad)
        leaf_paths.append(
            f'<path d="M 0,-12 C 7,-6 8,6 0,12 C -8,6 -7,-6 0,-12 Z" fill="{NAVY}" '
            f'transform="translate({lxi:.1f},{lyi:.1f}) rotate({tangent - 18:.1f}) scale(0.9, 0.8)" opacity="0.95" />'
        )

    wreath_svg = "\n    ".join(leaf_paths)

    # 2. Bottom knot / ornamental triple loop
    knot_svg = f'''
    <!-- Bottom Garland Ribbon Knot -->
    <g id="bottomKnot" transform="translate(400, 768)">
      <circle cx="-16" cy="0" r="9" fill="none" stroke="{NAVY}" stroke-width="3.5" />
      <circle cx="0" cy="0" r="11" fill="{NAVY}" stroke="{WHITE}" stroke-width="2" />
      <circle cx="16" cy="0" r="9" fill="none" stroke="{NAVY}" stroke-width="3.5" />
      <path d="M -28,4 C -36,12 -42,22 -44,28 C -38,26 -28,18 -20,10 Z" fill="{NAVY}" />
      <path d="M 28,4 C 36,12 42,22 44,28 C 38,26 28,18 20,10 Z" fill="{NAVY}" />
    </g>
    '''

    # 3. Eagle Wings & Feathers
    wing_feathers_left = f'''
      <!-- Left Wing Primary & Secondary Feathers -->
      <path d="M 400,225 C 360,210 290,195 210,210 C 230,222 250,230 275,232 C 240,236 220,242 205,250 C 230,256 260,258 290,255 C 255,263 235,272 225,280 C 255,283 285,279 320,270 C 290,282 275,294 270,302 C 300,300 335,290 365,278 C 345,292 335,306 332,314 C 360,307 385,290 400,275 Z" fill="{NAVY}" />
      <path d="M 390,230 Q 320,218 230,220" stroke="{WHITE}" stroke-width="2.5" fill="none" />
      <path d="M 385,242 Q 325,238 245,248" stroke="{WHITE}" stroke-width="2.5" fill="none" />
      <path d="M 380,254 Q 330,254 265,272" stroke="{WHITE}" stroke-width="2.5" fill="none" />
      <path d="M 375,266 Q 340,268 305,292" stroke="{WHITE}" stroke-width="2.5" fill="none" />
    '''

    wing_feathers_right = f'''
      <!-- Right Wing Primary & Secondary Feathers -->
      <path d="M 400,225 C 440,210 510,195 590,210 C 570,222 550,230 525,232 C 560,236 580,242 595,250 C 570,256 540,258 510,255 C 545,263 565,272 575,280 C 545,283 515,279 480,270 C 510,282 525,294 530,302 C 500,300 465,290 435,278 C 455,292 465,306 468,314 C 440,307 415,290 400,275 Z" fill="{NAVY}" />
      <path d="M 410,230 Q 480,218 570,220" stroke="{WHITE}" stroke-width="2.5" fill="none" />
      <path d="M 415,242 Q 475,238 555,248" stroke="{WHITE}" stroke-width="2.5" fill="none" />
      <path d="M 420,254 Q 470,254 535,272" stroke="{WHITE}" stroke-width="2.5" fill="none" />
      <path d="M 425,266 Q 460,268 495,292" stroke="{WHITE}" stroke-width="2.5" fill="none" />
    '''

    eagle_head_body = f'''
      <!-- Eagle Head, Crest, Eye, Beak, and Torso -->
      <g id="eagleHeadTorso">
        <!-- Breast & Torso feathers -->
        <path d="M 382,230 C 378,255 375,285 385,308 C 390,314 410,314 415,308 C 425,285 422,255 418,230 Z" fill="{NAVY}" />
        <!-- Feather chest scallops -->
        <path d="M 388,255 Q 400,262 412,255" stroke="{WHITE}" stroke-width="2" fill="none" />
        <path d="M 386,270 Q 400,278 414,270" stroke="{WHITE}" stroke-width="2" fill="none" />
        <path d="M 389,285 Q 400,293 411,285" stroke="{WHITE}" stroke-width="2" fill="none" />
        
        <!-- Neck and Head Crown -->
        <path d="M 390,230 C 388,212 390,192 400,185 C 404,182 410,182 414,186 C 418,190 417,205 422,212 C 426,215 431,215 434,220 C 428,223 420,223 416,227 C 414,233 412,235 410,238 Z" fill="{NAVY}" />
        <!-- Beak hooked downwards to right -->
        <path d="M 422,206 C 430,207 438,211 440,217 C 433,218 424,216 421,214 Z" fill="{NAVY}" stroke="{NAVY}" stroke-width="1.5" />
        <!-- Keen Eagle Eye -->
        <circle cx="410" cy="202" r="3.5" fill="{WHITE}" />
        <circle cx="411" cy="201.5" r="1.8" fill="{NAVY_DEEP}" />
        
        <!-- Tail Feathers Fan -->
        <path d="M 392,305 L 382,342 L 394,338 L 400,346 L 406,338 L 418,342 L 408,305 Z" fill="{NAVY}" />
        <path d="M 394,308 L 388,337" stroke="{WHITE}" stroke-width="1.5" />
        <path d="M 400,308 L 400,342" stroke="{WHITE}" stroke-width="1.5" />
        <path d="M 406,308 L 412,337" stroke="{WHITE}" stroke-width="1.5" />

        <!-- Talons gripping the scale horizontal beam -->
        <path d="M 384,312 C 381,318 382,324 386,325 C 389,325 391,320 391,314 Z" fill="{NAVY}" />
        <path d="M 416,312 C 419,318 418,324 414,325 C 411,325 409,320 409,314 Z" fill="{NAVY}" />
      </g>
    '''

    # 4. Scales of Justice
    scales_svg = f'''
    <!-- Scales of Justice / Municipal Authority Emblem -->
    <g id="scalesOfJustice">
      <!-- Top finial arrow / sphere -->
      <path d="M 400,305 L 404,315 L 396,315 Z" fill="{NAVY}" />
      <circle cx="400" cy="319" r="4.5" fill="{NAVY}" />
      
      <!-- Central Vertical Mast / Fluted Pillar -->
      <line x1="400" y1="324" x2="400" y2="480" stroke="{NAVY}" stroke-width="8" stroke-linecap="round" />
      <line x1="398" y1="330" x2="398" y2="475" stroke="{WHITE}" stroke-width="2" />
      
      <!-- Horizontal Balance Crossbeam with decorative tapered ends -->
      <path d="M 285,340 C 330,332 370,330 400,330 C 430,330 470,332 515,340 C 518,345 512,347 508,345 C 470,338 430,336 400,336 C 370,336 330,338 292,345 C 288,347 282,345 285,340 Z" fill="{NAVY}" />
      
      <!-- Left and Right Pivot rings -->
      <circle cx="288" cy="343" r="5" fill="none" stroke="{NAVY}" stroke-width="2.5" />
      <circle cx="512" cy="343" r="5" fill="none" stroke="{NAVY}" stroke-width="2.5" />
      
      <!-- Center pivot hub -->
      <circle cx="400" cy="333" r="7" fill="{NAVY}" stroke="{WHITE}" stroke-width="2" />

      <!-- Left Scale: Suspension Strings and Pan -->
      <g id="leftPan">
        <line x1="288" y1="348" x2="250" y2="418" stroke="{NAVY}" stroke-width="2" />
        <line x1="288" y1="348" x2="288" y2="419" stroke="{NAVY}" stroke-width="1.8" />
        <line x1="288" y1="348" x2="326" y2="418" stroke="{NAVY}" stroke-width="2" />
        <path d="M 246,418 C 252,438 324,438 330,418 Z" fill="{NAVY}" stroke="{NAVY}" stroke-width="2" />
        <path d="M 252,420 C 265,434 311,434 324,420 Z" fill="{WHITE}" opacity="0.3" />
        <ellipse cx="288" cy="418" rx="42" ry="4.5" fill="{NAVY}" />
      </g>

      <!-- Right Scale: Suspension Strings and Pan -->
      <g id="rightPan">
        <line x1="512" y1="348" x2="474" y2="418" stroke="{NAVY}" stroke-width="2" />
        <line x1="512" y1="348" x2="512" y2="419" stroke="{NAVY}" stroke-width="1.8" />
        <line x1="512" y1="348" x2="550" y2="418" stroke="{NAVY}" stroke-width="2" />
        <path d="M 470,418 C 476,438 548,438 554,418 Z" fill="{NAVY}" stroke="{NAVY}" stroke-width="2" />
        <path d="M 476,420 C 489,434 535,434 548,420 Z" fill="{WHITE}" opacity="0.3" />
        <ellipse cx="512" cy="418" rx="42" ry="4.5" fill="{NAVY}" />
      </g>
    </g>
    '''

    # 5. Addis Ababa Municipal Administration Building Facade
    building_svg = f'''
    <!-- Addis Ababa City Administration Hall / Municipal Colonnade Facade -->
    <g id="cityHallBuilding">
      <!-- Building Pedestal Base Platform -->
      <path d="M 220,536 L 580,536 L 586,544 L 214,544 Z" fill="{NAVY}" />
      <rect x="206" y="544" width="388" height="6" fill="{NAVY}" rx="1" />

      <!-- Main Floor Blocks (Left Wing, Center Entrance Tower, Right Wing) -->
      <!-- Left Wing Block (x: 228 to 365) -->
      <rect x="228" y="476" width="136" height="60" fill="{NAVY}" />
      <g fill="{WHITE}">
        <rect x="236" y="488" width="8" height="38" rx="1.5" />
        <rect x="250" y="488" width="8" height="38" rx="1.5" />
        <rect x="264" y="488" width="8" height="38" rx="1.5" />
        <rect x="278" y="488" width="8" height="38" rx="1.5" />
        <rect x="292" y="488" width="8" height="38" rx="1.5" />
        <rect x="306" y="488" width="8" height="38" rx="1.5" />
        <rect x="320" y="488" width="8" height="38" rx="1.5" />
        <rect x="334" y="488" width="8" height="38" rx="1.5" />
        <rect x="348" y="488" width="8" height="38" rx="1.5" />
      </g>
      <rect x="224" y="472" width="144" height="4.5" fill="{NAVY}" rx="1" />
      <rect x="230" y="480" width="132" height="3" fill="{WHITE}" />

      <!-- Right Wing Block (x: 436 to 572) -->
      <rect x="436" y="476" width="136" height="60" fill="{NAVY}" />
      <g fill="{WHITE}">
        <rect x="444" y="488" width="8" height="38" rx="1.5" />
        <rect x="458" y="488" width="8" height="38" rx="1.5" />
        <rect x="472" y="488" width="8" height="38" rx="1.5" />
        <rect x="486" y="488" width="8" height="38" rx="1.5" />
        <rect x="500" y="488" width="8" height="38" rx="1.5" />
        <rect x="514" y="488" width="8" height="38" rx="1.5" />
        <rect x="528" y="488" width="8" height="38" rx="1.5" />
        <rect x="542" y="488" width="8" height="38" rx="1.5" />
        <rect x="556" y="488" width="8" height="38" rx="1.5" />
      </g>
      <rect x="432" y="472" width="144" height="4.5" fill="{NAVY}" rx="1" />
      <rect x="438" y="480" width="132" height="3" fill="{WHITE}" />

      <!-- Center Grand Portal & Clock / Entrance Portico -->
      <rect x="368" y="456" width="64" height="80" fill="{NAVY}" />
      <rect x="364" y="452" width="72" height="5" fill="{NAVY}" rx="1" />
      
      <!-- Central Portal Archway Entrance -->
      <path d="M 384,536 L 384,498 C 384,488 416,488 416,498 L 416,536 Z" fill="{WHITE}" />
      <path d="M 390,536 L 390,502 C 390,494 410,494 410,502 L 410,536 Z" fill="{NAVY}" />
      <line x1="400" y1="492" x2="400" y2="536" stroke="{WHITE}" stroke-width="2" />
      
      <!-- Upper Portal Decorative Windows -->
      <circle cx="400" cy="466" r="4.5" fill="{WHITE}" />
      <rect x="376" y="474" width="10" height="12" fill="{WHITE}" rx="1" />
      <rect x="414" y="474" width="10" height="12" fill="{WHITE}" rx="1" />

      <!-- Decorative Step Lines below facade -->
      <line x1="200" y1="552" x2="600" y2="552" stroke="{NAVY}" stroke-width="2.5" />
    </g>
    '''

    # Complete SVG Assembly
    svg_content = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 800" width="800" height="800">
  <defs>
    <!-- Text arc paths: Upper arc runs clockwise over top, Lower arc runs counter-clockwise along bottom -->
    <path id="upperTextArc" d="M 96,400 A 304,304 0 1,1 704,400" fill="none" />
    <path id="lowerTextArc" d="M 104,420 A 298,298 0 0,0 696,420" fill="none" />
  </defs>

  <!-- Clean disc background -->
  <circle cx="400" cy="400" r="396" fill="{WHITE}" />

  <!-- Outer Protective Civic Wreath -->
  <g id="outerLaurelGarland">
    {wreath_svg}
    {knot_svg}
  </g>

  <!-- Concentric Structural Boundary Rings -->
  <circle cx="400" cy="400" r="346" fill="none" stroke="{NAVY}" stroke-width="5" />
  <circle cx="400" cy="400" r="338" fill="none" stroke="{NAVY}" stroke-width="1.8" />
  
  <circle cx="400" cy="400" r="268" fill="none" stroke="{NAVY}" stroke-width="1.8" />
  <circle cx="400" cy="400" r="260" fill="none" stroke="{NAVY}" stroke-width="5" />

  <!-- Divider Star Ornaments at 9 o'clock and 3 o'clock -->
  <g id="dividerStars" fill="{NAVY}">
    <!-- Left Star -->
    <g transform="translate(112, 400) scale(1.1)">
      <polygon points="0,-9 2.5,-3 8.5,-3 4,1 6,7 0,3.5 -6,7 -4,1 -8.5,-3 -2.5,-3" />
    </g>
    <!-- Right Star -->
    <g transform="translate(688, 400) scale(1.1)">
      <polygon points="0,-9 2.5,-3 8.5,-3 4,1 6,7 0,3.5 -6,7 -4,1 -8.5,-3 -2.5,-3" />
    </g>
  </g>

  <!-- Circular Ring Typography -->
  <!-- Upper Text: Amharic -->
  <text font-family="system-ui, -apple-system, 'Segoe UI', 'Noto Sans Ethiopic', 'Nyala', 'Abyssinica SIL', sans-serif" 
        font-size="28" 
        font-weight="800" 
        fill="{NAVY}" 
        letter-spacing="2.5">
    <textPath href="#upperTextArc" startOffset="50%" text-anchor="middle">
      የአዲስ አበባ ከተማ አስተዳደር የደንብ ማስከበር ባለሥልጣን
    </textPath>
  </text>

  <!-- Lower Text: English -->
  <text font-family="system-ui, -apple-system, 'Segoe UI', 'Helvetica Neue', Arial, sans-serif" 
        font-size="19.5" 
        font-weight="800" 
        fill="{NAVY}" 
        letter-spacing="2.8">
    <textPath href="#lowerTextArc" startOffset="50%" text-anchor="middle">
      ADDIS ABABA CITY ADMINISTRATION CODE ENFORCEMENT AUTHORITY
    </textPath>
  </text>

  <!-- Central Emblem Elements -->
  <!-- 1. The Heraldic Eagle -->
  {wing_feathers_left}
  {wing_feathers_right}
  {eagle_head_body}

  <!-- 2. Scales of Justice -->
  {scales_svg}

  <!-- 3. Municipal Administration City Hall Facade -->
  {building_svg}
</svg>
'''
    return svg_content

if __name__ == "__main__":
    svg = generate_svg()
    
    # Save to frontend/public/logo.svg
    fe_path = os.path.join("frontend", "public", "logo.svg")
    with open(fe_path, "w", encoding="utf-8") as f:
        f.write(svg)
    print("Written to", fe_path)
    
    # Save to backend/public/logo.svg
    be_path = os.path.join("backend", "public", "logo.svg")
    with open(be_path, "w", encoding="utf-8") as f:
        f.write(svg)
    print("Written to", be_path)
