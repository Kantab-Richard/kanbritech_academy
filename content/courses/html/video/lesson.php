<h2>Understand the topic</h2>
<p>The video element embeds a playable video with native controls. source provides a resource and its media type, while track can add WebVTT captions. Width and responsive CSS help the video fit the page. Use a poster image if useful, avoid unexpected autoplay, and remember that caption files must exist and match the spoken content.</p>
<h2>Worked example</h2>
<pre><code>&lt;video controls preload=&quot;metadata&quot; width=&quot;640&quot; poster=&quot;class-poster.jpg&quot;&gt;
  &lt;source src=&quot;class-tour.mp4&quot; type=&quot;video/mp4&quot;&gt;
  &lt;track kind=&quot;captions&quot; src=&quot;class-tour.en.vtt&quot; srclang=&quot;en&quot; label=&quot;English&quot; default&gt;
  &lt;p&gt;&lt;a href=&quot;class-tour.mp4&quot;&gt;Download the class tour&lt;/a&gt;&lt;/p&gt;
&lt;/video&gt;
&lt;p&gt;&lt;a href=&quot;class-tour-transcript.html&quot;&gt;Read the transcript&lt;/a&gt;&lt;/p&gt;</code></pre>
<p>Place your own poster, MP4, captions, and transcript at the specified paths. This lesson displays the source instead of embedding missing media files.</p>
<h2>Practice</h2>
<p>Write a minimal WebVTT caption cue lasting from zero to two seconds.</p>
<details><summary>Show a suggested answer</summary><pre><code>WEBVTT

00:00.000 --&gt; 00:02.000
Welcome to the class tour.</code></pre></details>
<h2>Common mistake</h2>
<p>Muted autoplay may be permitted in some circumstances, but autoplay with sound is often blocked. Do not make playback dependent on autoplay.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
